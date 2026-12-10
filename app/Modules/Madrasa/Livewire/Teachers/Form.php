<?php

namespace App\Modules\Madrasa\Livewire\Teachers;

use App\Core\Livewire\Concerns\HasToasts;
use App\Modules\Community\Enums\Gender;
use App\Modules\Madrasa\Teachers\Models\Teacher;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Edit a teacher. Teachers are added from user management (a user with the teacher role);
 * their details belong to the madrasa, not to the Jamaat person register.
 */
class Form extends Component
{
    use HasToasts;

    public const PERSON_FIELDS = ['full_name', 'full_name_local', 'gender', 'date_of_birth', 'father_name', 'mobile', 'address'];

    #[Locked]
    public int $teacherId;

    public array $person = [
        'full_name' => '', 'full_name_local' => '', 'gender' => '', 'date_of_birth' => '',
        'father_name' => '', 'mobile' => '', 'address' => '',
    ];

    public string $qualification = '';

    public string $joining_date = '';

    public string $notes = '';

    public function mount(Teacher $teacher): void
    {
        Gate::authorize('teachers.manage');

        $this->teacherId = $teacher->id;
        $this->qualification = (string) $teacher->qualification;
        $this->joining_date = $teacher->joining_date->toDateString();
        $this->notes = (string) $teacher->notes;

        foreach (self::PERSON_FIELDS as $field) {
            $value = $teacher->{$field};
            $this->person[$field] = $value instanceof \BackedEnum ? $value->value : ($value instanceof \DateTimeInterface ? $value->format('Y-m-d') : (string) $value);
        }
    }

    protected function rules(): array
    {
        return [
            'person.full_name' => ['required', 'string', 'max:150'],
            'person.full_name_local' => ['nullable', 'string', 'max:150'],
            'person.gender' => ['nullable', Rule::enum(Gender::class)],
            'person.date_of_birth' => ['nullable', 'date', 'before:today'],
            'person.father_name' => ['nullable', 'string', 'max:150'],
            'person.mobile' => ['nullable', 'regex:/^[6-9]\d{9}$/'],
            'person.address' => ['nullable', 'string', 'max:255'],
            'qualification' => ['nullable', 'string', 'max:150'],
            'joining_date' => ['required', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'person.full_name' => __('residents.fields.full_name'),
            'person.mobile' => __('residents.fields.mobile'),
        ];
    }

    public function save()
    {
        Gate::authorize('teachers.manage');
        $v = $this->validate();
        $blank = fn ($x) => $x === '' ? null : $x;

        $teacher = Teacher::findOrFail($this->teacherId);
        $teacher->update(array_map($blank, $v['person']) + [
            'qualification' => $v['qualification'] ?: null,
            'joining_date' => $v['joining_date'],
            'notes' => $v['notes'] ?: null,
        ]);

        $this->flashToast(__('madrasa.teachers.updated'));

        return $this->redirectRoute('madrasa.teachers.show', $teacher, navigate: true);
    }

    public function render()
    {
        return view('madrasa.teachers.form', ['title' => __('madrasa.teachers.edit')])->title(__('madrasa.teachers.edit'));
    }
}
