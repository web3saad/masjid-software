<?php

namespace App\Modules\Madrasa\Livewire\Academics;

use App\Core\Livewire\Concerns\HasToasts;
use App\Modules\Madrasa\Academics\Models\AcademicYear;
use App\Modules\Madrasa\Academics\Models\ClassSubject;
use App\Modules\Madrasa\Academics\Models\MadrasaClass;
use App\Modules\Madrasa\Academics\Models\Subject;
use App\Modules\Madrasa\Academics\Services\AcademicService;
use App\Modules\Madrasa\Examinations\Models\ExaminationSubject;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * The subjects each class studies this year. Type a name to add a subject to the selected class;
 * a name that already exists is reused, a new one is created. Max and pass marks are set per examination.
 */
class Subjects extends Component
{
    use HasToasts;

    #[Url(as: 'year')]
    public ?int $yearId = null;

    #[Url(as: 'class')]
    public ?int $classId = null;

    public string $newName = '';

    public bool $renaming = false;

    public ?int $renamingId = null;

    public array $form = [];

    public function mount(): void
    {
        Gate::authorize('academics.manage');
        $this->yearId ??= AcademicYear::current()?->id ?? AcademicYear::query()->orderByDesc('starts_on')->value('id');
        $this->classId ??= MadrasaClass::query()->where('is_active', true)->orderBy('level')->value('id');
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['yearId', 'classId'], true)) {
            unset($this->classSubjects);
        }
    }

    /** Every subject name already in use, offered as suggestions while typing. */
    #[Computed]
    public function suggestions(): array
    {
        return Subject::query()->where('is_active', true)->orderBy('sort_order')->get()->map(fn (Subject $s) => $s->name)->unique()->values()->all();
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

    public function add(AcademicService $service): void
    {
        Gate::authorize('academics.manage');
        $this->validate(['newName' => ['required', 'string', 'max:80']], [], ['newName' => __('madrasa.subjects.name')]);
        abort_unless($this->yearId && $this->classId, 404);

        $name = trim(preg_replace('/\s+/u', ' ', $this->newName));
        $subject = $this->findByName($name) ?? $this->createSubject($name);

        if ($this->classSubjects->contains('subject_id', $subject->id)) {
            $this->toast(__('madrasa.subjects.already_in_class', ['name' => $subject->name]), 'danger');

            return;
        }

        $service->setClassSubject($this->yearId, $this->classId, $subject->id, '100', '40', $this->classSubjects->count());
        $this->newName = '';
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

    public function rename(int $subjectId): void
    {
        Gate::authorize('academics.manage');
        $s = Subject::findOrFail($subjectId);
        $this->renamingId = $s->id;
        $this->form = [
            'name_en' => $s->getTranslation('name', 'en', false) ?? '',
            'name_kn' => $s->getTranslation('name', 'kn', false) ?? '',
            'name_ml' => $s->getTranslation('name', 'ml', false) ?? '',
        ];
        $this->resetValidation();
        $this->renaming = true;
    }

    public function saveRename(): void
    {
        Gate::authorize('academics.manage');
        $v = $this->validate([
            'form.name_en' => ['required', 'string', 'max:80'],
            'form.name_kn' => ['nullable', 'string', 'max:80'],
            'form.name_ml' => ['nullable', 'string', 'max:80'],
        ], [], ['form.name_en' => __('madrasa.subjects.name')])['form'];

        Subject::findOrFail($this->renamingId)->update([
            'name' => array_filter(['en' => $v['name_en'], 'kn' => $v['name_kn'], 'ml' => $v['name_ml']]),
        ]);

        $this->renaming = false;
        unset($this->classSubjects, $this->suggestions);
        $this->toast(__('accounting.setup.saved'));
    }

    /** An existing subject whose name (in any language) matches, ignoring case. */
    private function findByName(string $name): ?Subject
    {
        $key = mb_strtolower($name);

        return Subject::query()->get()->first(fn (Subject $s) => collect($s->getTranslations('name'))
            ->contains(fn ($translated) => mb_strtolower(trim((string) $translated)) === $key));
    }

    private function createSubject(string $name): Subject
    {
        $locale = app()->getLocale();

        return Subject::create([
            'code' => $this->uniqueCode($name),
            'name' => array_filter(['en' => $name, $locale => $name]),
            'is_default' => false,
            'is_active' => true,
            'sort_order' => Subject::withTrashed()->count(),
        ]);
    }

    private function uniqueCode(string $name): string
    {
        $base = Str::upper(Str::limit(Str::slug($name, '_'), 14, '')) ?: 'SUBJECT';
        $code = $base;

        for ($i = 2; Subject::withTrashed()->where('code', $code)->exists(); $i++) {
            $code = $base.'_'.$i;
        }

        return $code;
    }

    private function refreshClass(): void
    {
        unset($this->classSubjects, $this->suggestions);
    }

    public function render()
    {
        return view('madrasa.academics.subjects')->title(__('madrasa.subjects.title'));
    }
}
