<?php

namespace App\Modules\Madrasa\Livewire\Teachers;

use App\Core\Livewire\Concerns\HasToasts;
use App\Core\Livewire\Concerns\LooksUpRecords;
use App\Core\Support\Exceptions\BusinessRuleException;
use App\Modules\Madrasa\Livewire\Concerns\PicksPerson;
use App\Modules\Madrasa\Teachers\Models\Teacher;
use App\Modules\Madrasa\Teachers\Services\TeacherService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Form extends Component
{
    use HasToasts, LooksUpRecords, PicksPerson;

    #[Locked]
    public ?int $teacherId = null;

    public string $qualification = '';

    public string $joining_date = '';

    public string $notes = '';

    public bool $createLogin = true;

    public string $username = '';

    public string $email = '';

    public function mount(?Teacher $teacher = null): void
    {
        Gate::authorize('teachers.manage');
        $this->joining_date = now()->toDateString();

        if ($teacher?->exists) {
            $this->teacherId = $teacher->id;
            $this->qualification = (string) $teacher->qualification;
            $this->joining_date = $teacher->joining_date->toDateString();
            $this->notes = (string) $teacher->notes;
        }
    }

    protected function rules(): array
    {
        $rules = [
            'qualification' => ['nullable', 'string', 'max:150'],
            'joining_date' => ['required', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];

        if ($this->teacherId) {
            return $rules;
        }

        return $rules + $this->personRules() + [
            'username' => [Rule::requiredIf($this->createLogin), 'nullable', 'string', 'min:3', 'max:60', 'regex:/^[a-z0-9._-]+$/', Rule::unique('users', 'username')],
            'email' => ['nullable', 'email', 'max:190', Rule::unique('users', 'email')],
        ];
    }

    protected function validationAttributes(): array
    {
        return $this->personAttributes() + ['username' => __('users.fields.username')];
    }

    public function save(TeacherService $service)
    {
        Gate::authorize('teachers.manage');
        $v = $this->validate();
        $data = [
            'qualification' => $v['qualification'] ?: null,
            'joining_date' => $v['joining_date'],
            'notes' => $v['notes'] ?: null,
        ];

        if ($this->teacherId) {
            $teacher = Teacher::findOrFail($this->teacherId);
            $teacher->update($data);
            $this->flashToast(__('madrasa.teachers.updated'));

            return $this->redirectRoute('madrasa.teachers.show', $teacher, navigate: true);
        }

        try {
            $teacher = $service->create($this->personPayload(), $data);

            if ($this->createLogin) {
                // Shown once on the teacher's page, never stored in plain text.
                session()->flash('teacher_password', ['username' => $v['username'], 'password' => $service->createLogin($teacher, $v['username'], $v['email'] ?: null)]);
            }
        } catch (BusinessRuleException $e) {
            $this->addError($this->personMode === 'existing' ? 'resident_id' : 'person.full_name', $e->getMessage());

            return null;
        }

        $this->flashToast(__('madrasa.teachers.created', ['code' => $teacher->code]));

        return $this->redirectRoute('madrasa.teachers.show', $teacher, navigate: true);
    }

    public function render()
    {
        $title = $this->teacherId ? __('madrasa.teachers.edit') : __('madrasa.teachers.create');

        return view('madrasa.teachers.form', ['title' => $title])->title($title);
    }
}
