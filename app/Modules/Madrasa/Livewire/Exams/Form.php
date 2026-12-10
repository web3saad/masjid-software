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

    /** "{classId}_{subjectId}" => ['max_marks' => …, 'pass_marks' => …] for this exam */
    public array $marks = [];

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
            $this->marks = $exam->examinationSubjects()->get()->mapWithKeys(fn ($es) => [
                $es->class_id.'_'.$es->subject_id => ['max_marks' => (float) $es->max_marks, 'pass_marks' => (float) $es->pass_marks],
            ])->all();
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
            'academic_year_id' => ['required', 'integer', Rule::exists('academic_years', 'id')->whereNot('status', 'closed')],
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::enum(ExamType::class)],
            'grade_scale_id' => ['required', 'integer', 'exists:grade_scales,id'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'classIds' => ['required', 'array', 'min:1'],
            'classIds.*' => ['integer', 'exists:classes,id'],
            'marks' => ['array'],
            'marks.*.max_marks' => ['required', 'numeric', 'min:1', 'max:999'],
            'marks.*.pass_marks' => ['required', 'numeric', 'min:0', 'lte:marks.*.max_marks'],
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'classIds' => __('madrasa.classes.title'),
            'marks.*.max_marks' => __('madrasa.subjects.max_marks'),
            'marks.*.pass_marks' => __('madrasa.subjects.pass_marks'),
        ];
    }

    /** Subjects of the chosen classes, grouped by class, for the marks table. */
    #[Computed]
    public function markRows(): array
    {
        $classIds = array_map('intval', $this->classIds);

        if ($classIds === [] || ! $this->academic_year_id) {
            return [];
        }

        return MadrasaClass::query()->whereIn('id', $classIds)->orderBy('level')->get()
            ->map(fn (MadrasaClass $c) => [
                'class' => $c->name,
                'subjects' => ClassSubject::query()->with('subject')
                    ->where('academic_year_id', $this->academic_year_id)->where('class_id', $c->id)
                    ->orderBy('sort_order')->get()
                    ->map(fn (ClassSubject $cs) => ['key' => $c->id.'_'.$cs->subject_id, 'name' => $cs->subject->name])->all(),
            ])->all();
    }

    public function updatedClassIds(): void
    {
        unset($this->markRows);
        $this->fillMissingMarks();
    }

    public function updatedAcademicYearId(): void
    {
        unset($this->options, $this->markRows);
        $this->fillMissingMarks();
    }

    /** Subjects new to the table start at 100 max / 40 pass; values already typed are kept. */
    private function fillMissingMarks(): void
    {
        foreach ($this->markRows as $group) {
            foreach ($group['subjects'] as $s) {
                $this->marks[$s['key']] ??= [
                    'max_marks' => (float) ExaminationService::DEFAULT_MAX,
                    'pass_marks' => (float) ExaminationService::DEFAULT_PASS,
                ];
            }
        }
    }

    public function save(ExaminationService $service)
    {
        Gate::authorize('exams.manage');
        $v = $this->validate();
        $data = collect($v)->except($this->examId ? ['classIds', 'academic_year_id', 'marks'] : ['classIds', 'marks'])->all();
        $marks = collect($v['marks'] ?? [])->only(collect($this->markRows)->flatMap(fn ($g) => array_column($g['subjects'], 'key')))->all();

        try {
            if ($this->examId) {
                $exam = Examination::findOrFail($this->examId);
                $service->update($exam, $data, $v['classIds'], $marks);
            } else {
                $exam = $service->create($data, $v['classIds'], $marks);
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
