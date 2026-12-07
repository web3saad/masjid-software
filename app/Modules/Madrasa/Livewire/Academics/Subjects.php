<?php

namespace App\Modules\Madrasa\Livewire\Academics;

use App\Core\Livewire\Concerns\HasToasts;
use App\Core\Support\Exceptions\BusinessRuleException;
use App\Modules\Madrasa\Academics\Models\AcademicYear;
use App\Modules\Madrasa\Academics\Models\ClassSubject;
use App\Modules\Madrasa\Academics\Models\MadrasaClass;
use App\Modules\Madrasa\Academics\Models\Subject;
use App\Modules\Madrasa\Academics\Services\AcademicService;
use App\Modules\Madrasa\Examinations\Models\ExaminationSubject;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

/** The subject list, and which subjects each class studies this year (with marks). */
class Subjects extends Component
{
    use HasToasts;

    #[Url(as: 'year')]
    public ?int $yearId = null;

    #[Url(as: 'class')]
    public ?int $classId = null;

    /** class_subject id => ['max_marks' => …, 'pass_marks' => …] */
    public array $marks = [];

    public ?int $addSubjectId = null;

    public bool $editing = false;

    public ?int $editingId = null;

    public array $form = [];

    public function mount(): void
    {
        Gate::authorize('academics.manage');
        $this->yearId ??= AcademicYear::current()?->id ?? AcademicYear::query()->orderByDesc('starts_on')->value('id');
        $this->classId ??= MadrasaClass::query()->where('is_active', true)->orderBy('level')->value('id');
        $this->loadMarks();
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['yearId', 'classId'], true)) {
            unset($this->classSubjects);
            $this->loadMarks();
        }
    }

    #[Computed]
    public function subjects(): Collection
    {
        return Subject::query()->orderBy('sort_order')->orderBy('code')->get();
    }

    #[Computed]
    public function options(): array
    {
        return [
            'years' => AcademicYear::query()->orderByDesc('starts_on')->pluck('name', 'id')->all(),
            'classes' => MadrasaClass::query()->where('is_active', true)->orderBy('level')->get()->mapWithKeys(fn ($c) => [$c->id => $c->name])->all(),
        ];
    }

    #[Computed]
    public function classSubjects(): Collection
    {
        return ClassSubject::query()->with('subject')
            ->where('academic_year_id', $this->yearId)->where('class_id', $this->classId)
            ->orderBy('sort_order')->get();
    }

    public function addToClass(AcademicService $service): void
    {
        Gate::authorize('academics.manage');
        $this->validate(['addSubjectId' => ['required', 'integer', Rule::exists('subjects', 'id')]]);
        abort_unless($this->yearId && $this->classId, 404);

        $service->setClassSubject($this->yearId, $this->classId, $this->addSubjectId, '100', '40', $this->classSubjects->count());
        $this->addSubjectId = null;
        $this->refreshClass();
    }

    /** Adds every default subject not yet in the class (100 marks, pass 40). */
    public function addDefaults(AcademicService $service): void
    {
        Gate::authorize('academics.manage');
        abort_unless($this->yearId && $this->classId, 404);

        $existing = $this->classSubjects->pluck('subject_id')->all();
        foreach (Subject::query()->where('is_default', true)->where('is_active', true)->orderBy('sort_order')->get() as $i => $subject) {
            if (! in_array($subject->id, $existing, true)) {
                $service->setClassSubject($this->yearId, $this->classId, $subject->id, '100', '40', count($existing) + $i);
            }
        }

        $this->refreshClass();
    }

    public function saveMarks(AcademicService $service): void
    {
        Gate::authorize('academics.manage');
        $this->validate([
            'marks.*.max_marks' => ['required', 'numeric', 'min:1', 'max:999'],
            'marks.*.pass_marks' => ['required', 'numeric', 'min:0', 'max:999'],
        ]);

        try {
            foreach ($this->classSubjects as $cs) {
                $m = $this->marks[$cs->id] ?? null;
                if ($m) {
                    $service->setClassSubject($cs->academic_year_id, $cs->class_id, $cs->subject_id, (string) $m['max_marks'], (string) $m['pass_marks'], $cs->sort_order);
                }
            }
            $this->toast(__('accounting.setup.saved'));
        } catch (BusinessRuleException $e) {
            $this->toast($e->getMessage(), 'danger');
        }

        $this->refreshClass();
    }

    public function removeFromClass(int $id): void
    {
        Gate::authorize('academics.manage');
        $cs = ClassSubject::findOrFail($id);

        if (ExaminationSubject::query()->where('class_id', $cs->class_id)->where('subject_id', $cs->subject_id)
            ->whereHas('examination', fn ($q) => $q->where('academic_year_id', $cs->academic_year_id))->exists()) {
            $this->toast(__('madrasa.errors.subject_in_exam'), 'danger');

            return;
        }

        $cs->delete();
        $this->refreshClass();
    }

    public function editSubject(?int $id = null): void
    {
        $s = $id ? Subject::findOrFail($id) : null;
        $this->editingId = $s?->id;
        $this->form = [
            'code' => $s?->code ?? '',
            'name_en' => $s?->getTranslation('name', 'en', false) ?? '',
            'name_kn' => $s?->getTranslation('name', 'kn', false) ?? '',
            'name_ml' => $s?->getTranslation('name', 'ml', false) ?? '',
            'is_default' => $s?->is_default ?? false,
            'is_active' => $s?->is_active ?? true,
            'sort_order' => (string) ($s?->sort_order ?? $this->subjects->count()),
        ];
        $this->resetValidation();
        $this->editing = true;
    }

    public function saveSubject(): void
    {
        Gate::authorize('academics.manage');
        $v = $this->validate([
            'form.code' => ['required', 'string', 'max:20', 'alpha_dash', Rule::unique('subjects', 'code')->ignore($this->editingId)],
            'form.name_en' => ['required', 'string', 'max:80'],
            'form.name_kn' => ['nullable', 'string', 'max:80'],
            'form.name_ml' => ['nullable', 'string', 'max:80'],
            'form.is_default' => ['boolean'],
            'form.is_active' => ['boolean'],
            'form.sort_order' => ['required', 'integer', 'min:0', 'max:999'],
        ], [], ['form.code' => __('madrasa.subjects.code'), 'form.name_en' => __('madrasa.subjects.name')])['form'];

        $data = [
            'code' => strtoupper($v['code']),
            'name' => array_filter(['en' => $v['name_en'], 'kn' => $v['name_kn'], 'ml' => $v['name_ml']]),
            'is_default' => (bool) $v['is_default'],
            'is_active' => (bool) $v['is_active'],
            'sort_order' => (int) $v['sort_order'],
        ];

        $this->editingId ? Subject::findOrFail($this->editingId)->update($data) : Subject::create($data);
        $this->editing = false;
        unset($this->subjects);
        $this->toast(__('accounting.setup.saved'));
    }

    private function loadMarks(): void
    {
        $this->marks = $this->classSubjects->mapWithKeys(fn (ClassSubject $cs) => [
            $cs->id => ['max_marks' => (float) $cs->max_marks, 'pass_marks' => (float) $cs->pass_marks],
        ])->all();
    }

    private function refreshClass(): void
    {
        unset($this->classSubjects);
        $this->loadMarks();
    }

    public function render()
    {
        return view('madrasa.academics.subjects')->title(__('madrasa.subjects.title'));
    }
}
