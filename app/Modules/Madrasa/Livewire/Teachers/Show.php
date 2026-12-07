<?php

namespace App\Modules\Madrasa\Livewire\Teachers;

use App\Core\Livewire\Concerns\HasToasts;
use App\Core\Support\Exceptions\BusinessRuleException;
use App\Modules\Madrasa\Academics\Models\AcademicYear;
use App\Modules\Madrasa\Teachers\Enums\TeacherStatus;
use App\Modules\Madrasa\Teachers\Models\Teacher;
use App\Modules\Madrasa\Teachers\Services\TeacherService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Show extends Component
{
    use HasToasts;

    #[Locked]
    public int $teacherId;

    /** false | deactivate | login */
    public mixed $dialog = false;

    public string $leaving_date = '';

    public string $username = '';

    public string $email = '';

    public function mount(Teacher $teacher): void
    {
        Gate::authorize('teachers.manage');
        $this->teacherId = $teacher->id;
        $this->leaving_date = now()->toDateString();
    }

    #[Computed]
    public function teacher(): Teacher
    {
        return Teacher::with(['resident.household:id,code', 'user'])->findOrFail($this->teacherId);
    }

    /** Current-year assignments: division label => [class teacher?, subjects]. */
    #[Computed]
    public function assignments(): array
    {
        $yearId = AcademicYear::current()?->id;
        $rows = [];

        foreach ($this->teacher->classAssignments()->with('division.madrasaClass')->whereHas('division', fn ($q) => $q->where('academic_year_id', $yearId))->get() as $a) {
            $rows[$a->division_id] ??= ['division' => $a->division, 'class_teacher' => false, 'subjects' => []];
            $rows[$a->division_id]['class_teacher'] = $rows[$a->division_id]['class_teacher'] || $a->is_class_teacher;
        }

        foreach ($this->teacher->subjectAssignments()->with(['division.madrasaClass', 'subject'])->whereHas('division', fn ($q) => $q->where('academic_year_id', $yearId))->get() as $a) {
            $rows[$a->division_id] ??= ['division' => $a->division, 'class_teacher' => false, 'subjects' => []];
            $rows[$a->division_id]['subjects'][] = $a->subject->name;
        }

        return array_values($rows);
    }

    public function open(string $dialog): void
    {
        $this->resetErrorBag();
        $this->dialog = in_array($dialog, ['deactivate', 'login'], true) ? $dialog : false;
    }

    public function deactivate(TeacherService $service): void
    {
        Gate::authorize('teachers.manage');
        $this->validate(['leaving_date' => ['required', 'date', 'before_or_equal:today']]);
        $service->deactivate($this->teacher, $this->leaving_date, auth()->user());
        $this->dialog = false;
        $this->refresh(__('madrasa.teachers.deactivated'));
    }

    public function reactivate(TeacherService $service): void
    {
        Gate::authorize('teachers.manage');
        $service->reactivate($this->teacher);
        $this->refresh(__('madrasa.teachers.reactivated'));
    }

    public function login(TeacherService $service): void
    {
        Gate::authorize('teachers.manage');
        $v = $this->validate([
            'username' => ['required', 'string', 'min:3', 'max:60', 'regex:/^[a-z0-9._-]+$/', Rule::unique('users', 'username')],
            'email' => ['nullable', 'email', 'max:190', Rule::unique('users', 'email')],
        ], [], ['username' => __('users.fields.username')]);

        try {
            session()->flash('teacher_password', ['username' => $v['username'], 'password' => $service->createLogin($this->teacher, $v['username'], $v['email'] ?: null)]);
        } catch (BusinessRuleException $e) {
            $this->addError('username', $e->getMessage());

            return;
        }

        $this->redirectRoute('madrasa.teachers.show', $this->teacherId, navigate: true);
    }

    private function refresh(string $message): void
    {
        unset($this->teacher, $this->assignments);
        $this->toast($message);
    }

    public function render()
    {
        return view('madrasa.teachers.show', ['active' => $this->teacher->status === TeacherStatus::Active])
            ->title($this->teacher->resident->full_name);
    }
}
