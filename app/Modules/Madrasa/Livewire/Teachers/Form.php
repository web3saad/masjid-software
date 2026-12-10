<?php

namespace App\Modules\Madrasa\Livewire\Teachers;

use App\Core\Livewire\Concerns\HasToasts;
use App\Core\Support\Exceptions\BusinessRuleException;
use App\Modules\Community\Enums\Gender;
use App\Modules\Madrasa\Teachers\Models\Teacher;
use App\Modules\Madrasa\Teachers\Services\TeacherService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Add a teacher (optionally with a login), or edit one. Teacher details belong to the madrasa, not to the Jamaat person register. */
class Form extends Component
{
    use HasToasts;

    public const PERSON_FIELDS = ['full_name', 'full_name_local', 'gender', 'date_of_birth', 'father_name', 'mobile', 'address'];

    #[Locked]
    public ?int $teacherId = null;

    public array $person = [
        'full_name' => '', 'full_name_local' => '', 'gender' => 'male', 'date_of_birth' => '',
        'father_name' => '', 'mobile' => '', 'address' => '',
    ];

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

            foreach (self::PERSON_FIELDS as $field) {
                $value = $teacher->{$field};
                $this->person[$field] = $value instanceof \BackedEnum ? $value->value : ($value instanceof \DateTimeInterface ? $value->format('Y-m-d') : (string) $value);
            }
        }
    }

    protected function rules(): array
    {
        $rules = [
            'person.full_name' => ['required', 'string', 'max:150'],
            'person.full_name_local' => ['nullable', 'string', 'max:150'],
            'person.gender' => ['required', Rule::enum(Gender::class)],
            'person.date_of_birth' => ['nullable', 'date', 'before:today'],
            'person.father_name' => ['nullable', 'string', 'max:150'],
            'person.mobile' => ['nullable', 'regex:/^[6-9]\d{9}$/'],
            'person.address' => ['nullable', 'string', 'max:255'],
            'qualification' => ['nullable', 'string', 'max:150'],
            'joining_date' => ['required', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];

        if ($this->teacherId) {
            return $rules;
        }

        return $rules + [
            'username' => [Rule::requiredIf($this->createLogin), 'nullable', 'string', 'min:3', 'max:60', 'regex:/^[a-z0-9._-]+$/', Rule::unique('users', 'username')],
            'email' => ['nullable', 'email', 'max:190', Rule::unique('users', 'email')],
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'person.full_name' => __('residents.fields.full_name'),
            'person.mobile' => __('residents.fields.mobile'),
            'username' => __('users.fields.username'),
        ];
    }

    public function save(TeacherService $service)
    {
        Gate::authorize('teachers.manage');
        $v = $this->validate();
        $blank = fn ($x) => $x === '' ? null : $x;
        $person = array_map($blank, $v['person']);
        $data = [
            'qualification' => $v['qualification'] ?: null,
            'joining_date' => $v['joining_date'],
            'notes' => $v['notes'] ?: null,
        ];

        if ($this->teacherId) {
            $teacher = Teacher::findOrFail($this->teacherId);
            $teacher->update($data + $person);
            $this->flashToast(__('madrasa.teachers.updated'));

            return $this->redirectRoute('madrasa.teachers.show', $teacher, navigate: true);
        }

        try {
            $teacher = $service->create($person, $data);

            if ($this->createLogin) {
                // Shown once on the teacher's page, never stored in plain text.
                session()->flash('teacher_password', ['username' => $v['username'], 'password' => $service->createLogin($teacher, $v['username'], $v['email'] ?: null)]);
            }
        } catch (BusinessRuleException $e) {
            $this->addError('person.full_name', $e->getMessage());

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
