<?php

namespace App\Modules\Madrasa\Livewire\Students;

use App\Core\Livewire\Concerns\HasToasts;
use App\Core\Livewire\Concerns\LooksUpRecords;
use App\Core\Support\Exceptions\BusinessRuleException;
use App\Modules\Madrasa\Academics\Models\AcademicYear;
use App\Modules\Madrasa\Academics\Models\Division;
use App\Modules\Madrasa\Livewire\Concerns\PicksPerson;
use App\Modules\Madrasa\Students\Models\Student;
use App\Modules\Madrasa\Students\Services\StudentService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Form extends Component
{
    use HasToasts, LooksUpRecords, PicksPerson;

    public const FIELDS = ['admission_date', 'guardian_name', 'guardian_relation', 'guardian_mobile', 'previous_institution', 'notes'];

    #[Locked]
    public ?int $studentId = null;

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
            'admission_date' => ['required', 'date', 'before_or_equal:today'],
            'guardian_name' => ['nullable', 'string', 'max:150'],
            'guardian_relation' => ['nullable', 'string', 'max:40'],
            'guardian_mobile' => ['nullable', 'regex:/^[6-9]\d{9}$/'],
            'previous_institution' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];

        if ($this->studentId) {
            return $rules;
        }

        return $rules + $this->personRules() + ['division_id' => ['nullable', 'integer', 'exists:divisions,id']];
    }

    protected function validationAttributes(): array
    {
        return $this->personAttributes() + ['guardian_mobile' => __('madrasa.students.guardian_mobile')];
    }

    public function save(StudentService $service)
    {
        Gate::authorize('students.manage');
        $v = $this->validate();
        $data = array_map(fn ($x) => $x === '' ? null : $x, array_intersect_key($v, array_flip(self::FIELDS)));

        if ($this->studentId) {
            $student = Student::findOrFail($this->studentId);
            $student->update($data);
            $this->flashToast(__('madrasa.students.updated'));

            return $this->redirectRoute('madrasa.students.show', $student, navigate: true);
        }

        try {
            $student = $service->admit($this->personPayload(), $data, $this->division_id ? Division::findOrFail($this->division_id) : null);
        } catch (BusinessRuleException $e) {
            $this->addError($this->personMode === 'existing' ? 'resident_id' : 'division_id', $e->getMessage());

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
