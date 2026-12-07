<?php

namespace App\Modules\Madrasa\Livewire\Students;

use App\Core\Livewire\Concerns\HasToasts;
use App\Core\Support\Exceptions\BusinessRuleException;
use App\Modules\Madrasa\Academics\Models\Division;
use App\Modules\Madrasa\Students\Enums\StudentStatus;
use App\Modules\Madrasa\Students\Models\Student;
use App\Modules\Madrasa\Students\Services\StudentService;
use App\Modules\Madrasa\Teaching\TeacherScope;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Student profile. Teachers get a read-only view, and only for students in their divisions. */
class Show extends Component
{
    use HasToasts;

    #[Locked]
    public int $studentId;

    /** false | division | leave */
    public mixed $dialog = false;

    public ?int $division_id = null;

    public string $leave_status = 'transferred';

    public string $left_on = '';

    public string $reason = '';

    public function mount(Student $student): void
    {
        abort_unless(TeacherScope::allowsStudent(auth()->user(), $student) && auth()->user()->canAny(['students.view', 'madrasa.teach']), 403);
        $this->studentId = $student->id;
        $this->left_on = now()->toDateString();
    }

    #[Computed]
    public function student(): Student
    {
        return Student::with([
            'resident.household:id,code', 'guardian:id,full_name,code',
            'enrollments' => fn ($q) => $q->with(['academicYear', 'division.madrasaClass'])->orderByDesc('academic_year_id'),
        ])->findOrFail($this->studentId);
    }

    #[Computed]
    public function current()
    {
        return $this->student->enrollments->first(fn ($e) => $e->academicYear->is_current && $e->status->value === 'active');
    }

    #[Computed]
    public function divisionOptions(): array
    {
        $current = $this->current;

        return $current ? Division::query()->with('madrasaClass')->where('academic_year_id', $current->academic_year_id)->get()
            ->mapWithKeys(fn (Division $d) => [$d->id => $d->label()])->all() : [];
    }

    public function open(string $dialog): void
    {
        Gate::authorize('students.manage');
        $this->resetErrorBag();
        $this->division_id = $this->current?->division_id;
        $this->dialog = in_array($dialog, ['division', 'leave'], true) ? $dialog : false;
    }

    public function division(StudentService $service): void
    {
        Gate::authorize('students.manage');
        $this->validate(['division_id' => ['required', 'integer', Rule::in(array_keys($this->divisionOptions))]]);

        try {
            $service->changeDivision($this->current, Division::findOrFail($this->division_id));
        } catch (BusinessRuleException $e) {
            $this->addError('division_id', $e->getMessage());

            return;
        }

        $this->done(__('madrasa.students.division_changed'));
    }

    public function leave(StudentService $service): void
    {
        Gate::authorize('students.manage');
        $this->validate([
            'leave_status' => ['required', Rule::in(['transferred', 'inactive', 'graduated'])],
            'left_on' => ['required', 'date', 'before_or_equal:today'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);
        $service->leave($this->student, StudentStatus::from($this->leave_status), $this->left_on, $this->reason ?: null);
        $this->done(__('madrasa.students.left'));
    }

    private function done(string $message): void
    {
        $this->dialog = false;
        unset($this->student, $this->current, $this->divisionOptions);
        $this->toast($message);
    }

    public function render()
    {
        return view('madrasa.students.show', ['canManage' => auth()->user()->can('students.manage')])
            ->title($this->student->resident->full_name);
    }
}
