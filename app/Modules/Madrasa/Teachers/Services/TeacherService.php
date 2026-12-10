<?php

namespace App\Modules\Madrasa\Teachers\Services;

use App\Core\Audit\AuditLogger;
use App\Core\Auth\Role;
use App\Core\Auth\UserAccountService;
use App\Core\Sequences\SequenceGenerator;
use App\Core\Support\Exceptions\BusinessRuleException;
use App\Models\User;
use App\Modules\Community\Enums\ResidentHistoryEvent;
use App\Modules\Community\Models\Resident;
use App\Modules\Community\Services\ResidentService;
use App\Modules\Madrasa\Academics\Models\ClassSubject;
use App\Modules\Madrasa\Academics\Models\Division;
use App\Modules\Madrasa\Teachers\Enums\TeacherStatus;
use App\Modules\Madrasa\Teachers\Models\Teacher;
use App\Modules\Madrasa\Teachers\Models\TeacherClassAssignment;
use App\Modules\Madrasa\Teachers\Models\TeacherSubjectAssignment;
use Illuminate\Support\Facades\DB;

/** Teacher records (linked to a resident), their login and class/subject assignments. */
class TeacherService
{
    public function __construct(
        private readonly SequenceGenerator $sequences,
        private readonly ResidentService $residents,
        private readonly UserAccountService $accounts,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  int|array<string, mixed>  $person  an existing resident id, or the details of a new (non-member) person
     * @param  array<string, mixed>  $data  qualification, joining_date, notes
     */
    public function create(int|array $person, array $data): Teacher
    {
        return DB::transaction(function () use ($person, $data): Teacher {
            $resident = is_int($person)
                ? Resident::query()->findOrFail($person)
                : $this->residents->register($person + ['is_member' => false]);

            if (Teacher::withTrashed()->where('resident_id', $resident->id)->exists()) {
                throw BusinessRuleException::because('madrasa.teachers.errors.already_teacher');
            }

            $teacher = Teacher::create($data + [
                'code' => $this->sequences->next('teacher', 'TCH-', 4),
                'resident_id' => $resident->id,
                'status' => TeacherStatus::Active,
            ]);

            $this->residents->recordHistory($resident, ResidentHistoryEvent::LinkedAsTeacher, $teacher->code);

            return $teacher;
        });
    }

    /**
     * Gives the teacher a login with the teacher role.
     *
     * @return string the one-time temporary password
     */
    public function createLogin(Teacher $teacher, string $username, ?string $email = null): string
    {
        if ($teacher->user_id) {
            throw BusinessRuleException::because('madrasa.teachers.errors.has_login');
        }

        return DB::transaction(function () use ($teacher, $username, $email): string {
            [$user, $password] = $this->accounts->create([
                'name' => $teacher->resident->full_name,
                'username' => $username,
                'email' => $email,
            ], Role::Teacher);

            $teacher->update(['user_id' => $user->id]);

            return $password;
        });
    }

    /**
     * For a teacher login made on the user screen: adds the person to the register (non-member),
     * creates the teacher record linked to the login, and assigns the chosen divisions.
     * In each division the teacher becomes class teacher if there is none yet, and takes the
     * subjects that have no teacher yet; existing assignments of other teachers are kept.
     *
     * @param  list<int>  $divisionIds
     */
    public function createForUser(User $user, string $gender, array $divisionIds): Teacher
    {
        return DB::transaction(function () use ($user, $gender, $divisionIds): Teacher {
            $teacher = $this->create(['full_name' => $user->name, 'gender' => $gender], ['joining_date' => now()->toDateString()]);
            $teacher->update(['user_id' => $user->id]);

            foreach (Division::query()->whereIn('id', $divisionIds)->get() as $division) {
                $hasClassTeacher = TeacherClassAssignment::query()->where('division_id', $division->id)->where('is_class_teacher', true)->exists();
                $this->assignClass($teacher, $division, ! $hasClassTeacher);

                $taken = TeacherSubjectAssignment::query()->where('division_id', $division->id)->pluck('subject_id')->all();
                $subjectIds = ClassSubject::query()->where('academic_year_id', $division->academic_year_id)
                    ->where('class_id', $division->class_id)->whereNotIn('subject_id', $taken)->pluck('subject_id');

                foreach ($subjectIds as $subjectId) {
                    $this->assignSubject($teacher, $division, (int) $subjectId);
                }
            }

            return $teacher;
        });
    }

    public function assignClass(Teacher $teacher, Division $division, bool $classTeacher): TeacherClassAssignment
    {
        $this->assertActive($teacher);

        return DB::transaction(function () use ($teacher, $division, $classTeacher): TeacherClassAssignment {
            if ($classTeacher) {
                // One class teacher per division: hand the role over.
                TeacherClassAssignment::query()->where('division_id', $division->id)->where('teacher_id', '!=', $teacher->id)
                    ->where('is_class_teacher', true)->update(['is_class_teacher' => false]);
            }

            return TeacherClassAssignment::query()->updateOrCreate(
                ['teacher_id' => $teacher->id, 'division_id' => $division->id],
                ['is_class_teacher' => $classTeacher],
            );
        });
    }

    /** A subject in a division has one teacher; assigning replaces the previous one. */
    public function assignSubject(Teacher $teacher, Division $division, int $subjectId): TeacherSubjectAssignment
    {
        $this->assertActive($teacher);

        return TeacherSubjectAssignment::query()->updateOrCreate(
            ['division_id' => $division->id, 'subject_id' => $subjectId],
            ['teacher_id' => $teacher->id],
        );
    }

    public function deactivate(Teacher $teacher, string $leavingDate, User $actor): void
    {
        DB::transaction(function () use ($teacher, $leavingDate, $actor): void {
            $teacher->update(['status' => TeacherStatus::Inactive, 'leaving_date' => $leavingDate]);

            // Current-year assignments end with the teacher; past years keep their history.
            $teacher->classAssignments()->whereHas('division.academicYear', fn ($q) => $q->where('is_current', true))->delete();
            $teacher->subjectAssignments()->whereHas('division.academicYear', fn ($q) => $q->where('is_current', true))->delete();

            if ($teacher->user && $teacher->user->is_active) {
                $this->accounts->deactivate($teacher->user, $actor);
            }

            $this->audit->record('updated', $teacher, ['status' => 'active'], ['status' => 'inactive']);
        });
    }

    public function reactivate(Teacher $teacher): void
    {
        $teacher->update(['status' => TeacherStatus::Active, 'leaving_date' => null]);

        if ($teacher->user && ! $teacher->user->is_active) {
            $this->accounts->activate($teacher->user);
        }
    }

    private function assertActive(Teacher $teacher): void
    {
        if ($teacher->status !== TeacherStatus::Active) {
            throw BusinessRuleException::because('madrasa.teachers.errors.inactive');
        }
    }
}
