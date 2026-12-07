<?php

namespace App\Modules\Madrasa\Students\Services;

use App\Core\Audit\AuditLogger;
use App\Core\Sequences\SequenceGenerator;
use App\Core\Support\Exceptions\BusinessRuleException;
use App\Modules\Community\Enums\ResidentHistoryEvent;
use App\Modules\Community\Models\Resident;
use App\Modules\Community\Services\ResidentService;
use App\Modules\Madrasa\Academics\Enums\AcademicYearStatus;
use App\Modules\Madrasa\Academics\Models\Division;
use App\Modules\Madrasa\Students\Enums\EnrollmentStatus;
use App\Modules\Madrasa\Students\Enums\StudentStatus;
use App\Modules\Madrasa\Students\Models\Student;
use App\Modules\Madrasa\Students\Models\StudentEnrollment;
use Illuminate\Support\Facades\DB;

/** Admissions, enrolment in a division, year-end promotion and leaving. */
class StudentService
{
    public const PROMOTION_ACTIONS = ['promote', 'retain', 'graduate', 'withdraw'];

    public function __construct(
        private readonly SequenceGenerator $sequences,
        private readonly ResidentService $residents,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  int|array<string, mixed>  $person  existing resident id, or details of a new (non-member) person
     * @param  array<string, mixed>  $data  admission_no?, admission_date, guardian_*, previous_institution, notes
     */
    public function admit(int|array $person, array $data, ?Division $division = null): Student
    {
        return DB::transaction(function () use ($person, $data, $division): Student {
            $resident = is_int($person)
                ? Resident::query()->findOrFail($person)
                : $this->residents->register($person + ['is_member' => false]);

            if (Student::withTrashed()->where('resident_id', $resident->id)->exists()) {
                throw BusinessRuleException::because('madrasa.students.errors.already_student');
            }

            $year = now()->year;
            $student = Student::create(array_filter($data, fn ($v) => $v !== null && $v !== '') + [
                'code' => $this->sequences->next('student', 'STU-', 5),
                'admission_no' => $this->sequences->next("admission.{$year}", "ADM/{$year}/", 4),
                'resident_id' => $resident->id,
                'status' => StudentStatus::Active,
            ]);

            $this->residents->recordHistory($resident, ResidentHistoryEvent::LinkedAsStudent, $student->code);

            if ($division) {
                $this->enroll($student, $division, $data['admission_date'] ?? now()->toDateString());
            }

            return $student;
        });
    }

    public function enroll(Student $student, Division $division, ?string $date = null): StudentEnrollment
    {
        $division->loadMissing('academicYear');

        if ($division->academicYear->status === AcademicYearStatus::Closed) {
            throw BusinessRuleException::because('madrasa.errors.year_closed');
        }

        if (StudentEnrollment::query()->where('student_id', $student->id)->where('academic_year_id', $division->academic_year_id)->exists()) {
            throw BusinessRuleException::because('madrasa.students.errors.already_enrolled');
        }

        $this->assertCapacity($division);

        return StudentEnrollment::create([
            'student_id' => $student->id,
            'academic_year_id' => $division->academic_year_id,
            'division_id' => $division->id,
            'roll_number' => $this->nextRoll($division),
            'status' => EnrollmentStatus::Active,
            'enrolled_on' => $date ?? now()->toDateString(),
        ]);
    }

    /** Moves an active enrolment to another division of the same year. */
    public function changeDivision(StudentEnrollment $enrollment, Division $division): StudentEnrollment
    {
        if ($division->academic_year_id !== $enrollment->academic_year_id) {
            throw BusinessRuleException::because('madrasa.students.errors.other_year');
        }

        if ($division->id === $enrollment->division_id) {
            return $enrollment;
        }

        $this->assertCapacity($division);
        $enrollment->update(['division_id' => $division->id, 'roll_number' => $this->nextRoll($division)]);

        return $enrollment;
    }

    /**
     * Year-end decision for one enrolment.
     *
     * @param  string  $action  promote | retain | graduate | withdraw
     */
    public function promote(StudentEnrollment $enrollment, string $action, ?Division $target = null): ?StudentEnrollment
    {
        if (! in_array($action, self::PROMOTION_ACTIONS, true)) {
            throw new \InvalidArgumentException("Unknown promotion action [$action].");
        }

        if ($enrollment->status !== EnrollmentStatus::Active) {
            throw BusinessRuleException::because('madrasa.students.errors.not_active');
        }

        if (in_array($action, ['promote', 'retain'], true)) {
            if (! $target || $target->academic_year_id === $enrollment->academic_year_id) {
                throw BusinessRuleException::because('madrasa.students.errors.target_year');
            }
        }

        return DB::transaction(function () use ($enrollment, $action, $target): ?StudentEnrollment {
            $student = $enrollment->student;
            $end = now()->toDateString();

            $enrollment->update([
                'status' => match ($action) {
                    'promote' => EnrollmentStatus::Promoted,
                    'retain' => EnrollmentStatus::Retained,
                    'graduate' => EnrollmentStatus::Graduated,
                    'withdraw' => EnrollmentStatus::Withdrawn,
                },
                'ended_on' => $end,
            ]);

            if ($action === 'graduate') {
                $student->update(['status' => StudentStatus::Graduated, 'left_on' => $end]);
            } elseif ($action === 'withdraw') {
                $student->update(['status' => StudentStatus::Inactive, 'left_on' => $end]);
            }

            $this->audit->record('promoted', $student, null, ['action' => $action, 'to' => $target?->id]);

            return $target ? $this->enroll($student, $target, $target->academicYear->starts_on->toDateString()) : null;
        });
    }

    public function leave(Student $student, StudentStatus $status, string $date, ?string $reason): void
    {
        if ($status === StudentStatus::Active) {
            throw new \InvalidArgumentException('Use reactivate() to make a student active.');
        }

        DB::transaction(function () use ($student, $status, $date, $reason): void {
            $student->enrollments()->where('status', EnrollmentStatus::Active)->update([
                'status' => $status === StudentStatus::Transferred ? EnrollmentStatus::TransferredOut : EnrollmentStatus::Withdrawn,
                'ended_on' => $date,
            ]);

            $student->update(['status' => $status, 'left_on' => $date, 'leaving_reason' => $reason]);
            $this->audit->record('updated', $student, ['status' => 'active'], ['status' => $status->value], $reason);
        });
    }

    private function nextRoll(Division $division): int
    {
        return (int) StudentEnrollment::query()->where('division_id', $division->id)->lockForUpdate()->max('roll_number') + 1;
    }

    private function assertCapacity(Division $division): void
    {
        if ($division->capacity && $division->enrollments()->where('status', EnrollmentStatus::Active)->count() >= $division->capacity) {
            throw BusinessRuleException::because('madrasa.students.errors.division_full', ['division' => $division->label()]);
        }
    }
}
