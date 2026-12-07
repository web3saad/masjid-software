<?php

namespace App\Modules\Madrasa\Livewire\Exams;

use App\Core\Livewire\Concerns\HasToasts;
use App\Core\Support\Exceptions\BusinessRuleException;
use App\Modules\Madrasa\Academics\Models\AcademicYear;
use App\Modules\Madrasa\Academics\Models\ClassSubject;
use App\Modules\Madrasa\Academics\Models\GradeScale;
use App\Modules\Madrasa\Academics\Models\MadrasaClass;
use App\Modules\Madrasa\Examinations\Enums\ExamType;
use App\Modules\Madrasa\Examinations\Models\Examination;
use App\Modules\Madrasa\Examinations\Services\ExaminationService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Form extends Component
{
    use HasToasts;

    #[Locked]
    public ?int $examId = null;

    public ?int $academic_year_id = null;

    public string $name = '';

    public string $type = 'quarterly';

    public ?int $grade_scale_id = null;

    public string $starts_on = '';

    public string $ends_on = '';

    /** @var list<int|string> */
    public array $classIds = [];

    public function mount(?Examination $exam = null): void
    {
        Gate::authorize('exams.manage');
        $this->academic_year_id = AcademicYear::current()?->id;
        $this->grade_scale_id = GradeScale::query()->where('is_default', true)->value('id') ?? GradeScale::query()->value('id');

        if ($exam?->exists) {
            $this->examId = $exam->id;
            $this->fill($exam->only(['academic_year_id', 'name', 'grade_scale_id']));
            $this->type = $exam->type->value;
            $this->starts_on = $exam->starts_on->toDateString();
            $this->ends_on = $exam->ends_on->toDateString();
            $this->classIds = $exam->examinationSubjects()->distinct()->pluck('class_id')->map(fn ($id) => (string) $id)->all();
        }
    }

    #[Computed]
    public function options(): array
    {
        $configured = ClassSubject::query()->where('academic_year_id', $this->academic_year_id)->distinct()->pluck('class_id')->all();

        return [
            'years' => AcademicYear::query()->where('status', '!=', 'closed')->orderByDesc('starts_on')->pluck('name', 'id')->all(),
            'scales' => GradeScale::query()->orderBy('name')->pluck('name', 'id')->all(),
            'classes' => MadrasaClass::query()->where('is_active', true)->orderBy('level')->get()
                ->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'ready' => in_array($c->id, $configured)]),
        ];
    }

    protected function rules(): array
    {
        return [
            'academic_year_id' => ['required', 'integer', Rule::exists('academic_years', 'id')->where('status', '!=', 'closed')],
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::enum(ExamType::class)],
            'grade_scale_id' => ['required', 'integer', 'exists:grade_scales,id'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'classIds' => ['required', 'array', 'min:1'],
            'classIds.*' => ['integer', 'exists:classes,id'],
        ];
    }

    protected function validationAttributes(): array
    {
        return ['classIds' => __('madrasa.classes.title')];
    }

    public function save(ExaminationService $service)
    {
        Gate::authorize('exams.manage');
        $v = $this->validate();
        $data = collect($v)->except($this->examId ? ['classIds', 'academic_year_id'] : ['classIds'])->all();

        try {
            if ($this->examId) {
                $exam = Examination::findOrFail($this->examId);
                $service->update($exam, $data, $v['classIds']);
            } else {
                $exam = $service->create($data, $v['classIds']);
            }
        } catch (BusinessRuleException $e) {
            $this->addError('classIds', $e->getMessage());

            return null;
        }

        $this->flashToast(__('madrasa.exams.saved'));

        return $this->redirectRoute('madrasa.exams.show', $exam, navigate: true);
    }

    public function render()
    {
        $title = $this->examId ? __('madrasa.exams.edit') : __('madrasa.exams.create');

        return view('madrasa.exams.form', ['title' => $title])->title($title);
    }
}
