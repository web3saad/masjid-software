<?php

namespace App\Modules\Madrasa\Livewire\Academics;

use App\Core\Livewire\Concerns\HasToasts;
use App\Core\Support\Exceptions\BusinessRuleException;
use App\Modules\Madrasa\Academics\Models\ClassSubject;
use App\Modules\Madrasa\Academics\Models\Division;
use App\Modules\Madrasa\Students\Enums\EnrollmentStatus;
use App\Modules\Madrasa\Students\Models\Student;
use App\Modules\Madrasa\Students\Services\StudentService;
use App\Modules\Madrasa\Teachers\Enums\TeacherStatus;
use App\Modules\Madrasa\Teachers\Models\Teacher;
use App\Modules\Madrasa\Teachers\Models\TeacherClassAssignment;
use App\Modules\Madrasa\Teachers\Models\TeacherSubjectAssignment;
use App\Modules\Madrasa\Teachers\Services\TeacherService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Json;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** One division: its students, class teacher and subject teachers. */
class DivisionShow extends Component
{
    use HasToasts;

    #[Locked]
    public int $divisionId;

    public ?int $classTeacherId = null;

    /** subject_id => teacher_id */
    public array $subjectTeachers = [];

    public ?int $student_id = null;

    public function mount(Division $division): void
    {
        Gate::authorize('academics.manage');
        $this->divisionId = $division->id;
        $this->loadAssignments();
    }

    #[Computed]
    public function division(): Division
    {
        return Division::with(['academicYear', 'madrasaClass'])->findOrFail($this->divisionId);
    }

    #[Computed]
    public function students(): Collection
    {
        return $this->division->enrollments()->where('status', EnrollmentStatus::Active)
            ->with('student.resident:id,full_name,gender,date_of_birth')->orderBy('roll_number')->get();
    }

    #[Computed]
    public function subjects(): Collection
    {
        return ClassSubject::query()->with('subject')
            ->where('academic_year_id', $this->division->academic_year_id)->where('class_id', $this->division->class_id)
            ->orderBy('sort_order')->get();
    }

    #[Computed]
    public function teachers(): array
    {
        return Teacher::query()->where('status', TeacherStatus::Active)->with('resident:id,full_name')->get()
            ->sortBy('resident.full_name')->mapWithKeys(fn (Teacher $t) => [$t->id => $t->resident->full_name.' ('.$t->code.')'])->all();
    }

    public function saveTeachers(TeacherService $service): void
    {
        Gate::authorize('academics.manage');
        $division = $this->division;

        try {
            if ($this->classTeacherId) {
                $service->assignClass(Teacher::findOrFail($this->classTeacherId), $division, true);
            } else {
                TeacherClassAssignment::query()->where('division_id', $division->id)->where('is_class_teacher', true)->update(['is_class_teacher' => false]);
            }

            foreach ($this->subjects as $cs) {
                $teacherId = (int) ($this->subjectTeachers[$cs->subject_id] ?? 0);

                if ($teacherId) {
                    $service->assignSubject(Teacher::findOrFail($teacherId), $division, $cs->subject_id);
                } else {
                    TeacherSubjectAssignment::query()->where('division_id', $division->id)->where('subject_id', $cs->subject_id)->delete();
                }
            }

            $this->toast(__('accounting.setup.saved'));
        } catch (BusinessRuleException $e) {
            $this->toast($e->getMessage(), 'danger');
        }

        $this->loadAssignments();
    }

    /** Students without an enrolment this year, for the "add student" picker. */
    #[Json]
    public function lookupStudents(string $term, mixed $extra = null): array
    {
        Gate::authorize('academics.manage');
        $like = '%'.addcslashes(trim($term), '\\%_').'%';

        return Student::query()->active()
            ->whereDoesntHave('enrollments', fn ($q) => $q->where('academic_year_id', $this->division->academic_year_id))
            ->where(fn ($q) => $q->where('code', 'like', $like)->orWhere('admission_no', 'like', $like)
                ->orWhereHas('resident', fn ($r) => $r->where('full_name', 'like', $like)))
            ->with('resident:id,full_name')->limit(12)->get()
            ->map(fn (Student $s) => ['id' => $s->id, 'label' => $s->resident->full_name.' ('.$s->code.')', 'sub' => $s->admission_no])
            ->all();
    }

    public function enrollStudent(StudentService $service): void
    {
        Gate::authorize('students.manage');
        $this->validate(['student_id' => ['required', 'integer']]);

        try {
            $service->enroll(Student::findOrFail($this->student_id), $this->division);
            $this->toast(__('madrasa.students.enrolled'));
        } catch (BusinessRuleException $e) {
            $this->toast($e->getMessage(), 'danger');
        }

        $this->student_id = null;
        unset($this->students);
    }

    private function loadAssignments(): void
    {
        $this->classTeacherId = TeacherClassAssignment::query()->where('division_id', $this->divisionId)->where('is_class_teacher', true)->value('teacher_id');
        $this->subjectTeachers = TeacherSubjectAssignment::query()->where('division_id', $this->divisionId)->pluck('teacher_id', 'subject_id')->all();
    }

    public function render()
    {
        return view('madrasa.academics.division')->title($this->division->label());
    }
}
