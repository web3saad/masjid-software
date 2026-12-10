<?php

namespace App\Modules\Madrasa\Livewire\Students;

use App\Core\Livewire\Concerns\HasToasts;
use App\Core\Support\Exceptions\BusinessRuleException;
use App\Modules\Community\Enums\Gender;
use App\Modules\Madrasa\Academics\Models\AcademicYear;
use App\Modules\Madrasa\Academics\Models\Division;
use App\Modules\Madrasa\Students\Models\Student;
use App\Modules\Madrasa\Students\Services\StudentService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Admit a student, or edit one. A student's details belong to the madrasa, not to the Jamaat person register. */
class Form extends Component
{
    use HasToasts;

    public const FIELDS = ['admission_date', 'guardian_name', 'guardian_relation', 'guardian_mobile', 'previous_institution', 'notes'];

    public const PERSON_FIELDS = ['full_name', 'full_name_local', 'gender', 'date_of_birth', 'father_name', 'mobile', 'address'];

    #[Locked]
    public ?int $studentId = null;

    public array $person = [
        'full_name' => '', 'full_name_local' => '', 'gender' => 'male', 'date_of_birth' => '',
        'father_name' => '', 'mobile' => '', 'address' => '',
    ];

    public string $admission_date = '';

    public string $guardian_name = '';

    public string $guardian_relation = '';

    public string $guardian_mobile = '';

    public string $previous_institution = '';

    public string $notes = '';

    public ?int $division_id = null;

    public function mount(?Student $student = null): void
    {
        Gate::authorize('students.manage');
        $this->admission_date = now()->toDateString();

        if ($student?->exists) {
            $this->studentId = $student->id;

            foreach (self::FIELDS as $field) {
                $value = $student->{$field};
                $this->{$field} = $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : (string) $value;
            }

            foreach (self::PERSON_FIELDS as $field) {
                $value = $student->{$field};
                $this->person[$field] = $value instanceof \BackedEnum ? $value->value : ($value instanceof \DateTimeInterface ? $value->format('Y-m-d') : (string) $value);
            }
        }
    }

    #[Computed]
    public function divisions(): array
    {
        return Division::query()->with('madrasaClass')->where('academic_year_id', AcademicYear::current()?->id)->get()
            ->sortBy(fn (Division $d) => [$d->madrasaClass->level, $d->name])
            ->mapWithKeys(fn (Division $d) => [$d->id => $d->label()])->all();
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
            'admission_date' => ['required', 'date', 'before_or_equal:today'],
            'guardian_name' => ['nullable', 'string', 'max:150'],
            'guardian_relation' => ['nullable', 'string', 'max:40'],
            'guardian_mobile' => ['nullable', 'regex:/^[6-9]\d{9}$/'],
            'previous_institution' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];

        return $this->studentId ? $rules : $rules + ['division_id' => ['nullable', 'integer', 'exists:divisions,id']];
    }

    protected function validationAttributes(): array
    {
        return [
            'person.full_name' => __('residents.fields.full_name'),
            'person.mobile' => __('residents.fields.mobile'),
            'guardian_mobile' => __('madrasa.students.guardian_mobile'),
        ];
    }

    public function save(StudentService $service)
    {
        Gate::authorize('students.manage');
        $v = $this->validate();
        $blank = fn ($x) => $x === '' ? null : $x;
        $data = array_map($blank, array_intersect_key($v, array_flip(self::FIELDS)));
        $person = array_map($blank, $v['person']);

        if ($this->studentId) {
            $student = Student::findOrFail($this->studentId);
            $student->update($data + $person);
            $this->flashToast(__('madrasa.students.updated'));

            return $this->redirectRoute('madrasa.students.show', $student, navigate: true);
        }

        try {
            $student = $service->admit($person, $data, $this->division_id ? Division::findOrFail($this->division_id) : null);
        } catch (BusinessRuleException $e) {
            $this->addError('division_id', $e->getMessage());

            return null;
        }

        $this->flashToast(__('madrasa.students.created', ['code' => $student->code]));

        return $this->redirectRoute('madrasa.students.show', $student, navigate: true);
    }

    public function render()
    {
        $title = $this->studentId ? __('madrasa.students.edit') : __('madrasa.students.create');

        return view('madrasa.students.form', ['title' => $title])->title($title);
    }
}
