<?php

namespace App\Modules\Madrasa\Livewire\Academics;

use App\Core\Livewire\Concerns\HasToasts;
use App\Core\Support\Exceptions\BusinessRuleException;
use App\Modules\Madrasa\Academics\Models\AcademicYear;
use App\Modules\Madrasa\Academics\Models\Division;
use App\Modules\Madrasa\Academics\Models\MadrasaClass;
use App\Modules\Madrasa\Academics\Services\AcademicService;
use App\Modules\Madrasa\Students\Enums\EnrollmentStatus;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Permanent class levels and, for the selected year, their divisions. */
class Classes extends Component
{
    use HasToasts;

    #[Url(as: 'year')]
    public ?int $yearId = null;

    /** Dialog: 'class' | 'division' | false */
    public mixed $dialog = false;

    public ?int $editingId = null;

    public array $form = [];

    public function mount(): void
    {
        Gate::authorize('academics.manage');
        $this->yearId ??= AcademicYear::current()?->id ?? AcademicYear::query()->orderByDesc('starts_on')->value('id');
    }

    #[Computed]
    public function years(): array
    {
        return AcademicYear::query()->orderByDesc('starts_on')->pluck('name', 'id')->all();
    }

    #[Computed]
    public function classes(): Collection
    {
        return MadrasaClass::query()
            ->orderBy('level')
            ->with(['divisions' => fn ($q) => $q->where('academic_year_id', $this->yearId)->orderBy('name')
                ->withCount(['enrollments as students_count' => fn ($e) => $e->where('status', EnrollmentStatus::Active)])
                ->with(['classAssignments' => fn ($a) => $a->where('is_class_teacher', true)->with('teacher.resident:id,full_name')])])
            ->get();
    }

    public function editClass(?int $id = null): void
    {
        $class = $id ? MadrasaClass::findOrFail($id) : null;
        $this->editingId = $class?->id;
        $this->form = [
            'name_en' => $class?->getTranslation('name', 'en', false) ?? '',
            'name_kn' => $class?->getTranslation('name', 'kn', false) ?? '',
            'name_ml' => $class?->getTranslation('name', 'ml', false) ?? '',
            'level' => (string) ($class?->level ?? ((int) MadrasaClass::max('level') + 1)),
            'is_active' => $class?->is_active ?? true,
        ];
        $this->resetValidation();
        $this->dialog = 'class';
    }

    public function editDivision(int $classId, ?int $id = null): void
    {
        $division = $id ? Division::findOrFail($id) : null;
        $this->editingId = $division?->id;
        $this->form = [
            'class_id' => $classId,
            'name' => $division?->name ?? $this->nextDivisionName($classId),
            'capacity' => (string) ($division?->capacity ?? ''),
        ];
        $this->resetValidation();
        $this->dialog = 'division';
    }

    public function saveClass(): void
    {
        Gate::authorize('academics.manage');
        $v = $this->validate([
            'form.name_en' => ['required', 'string', 'max:60'],
            'form.name_kn' => ['nullable', 'string', 'max:60'],
            'form.name_ml' => ['nullable', 'string', 'max:60'],
            'form.level' => ['required', 'integer', 'min:0', 'max:999', Rule::unique('classes', 'level')->ignore($this->editingId)],
            'form.is_active' => ['boolean'],
        ], [], ['form.name_en' => __('madrasa.classes.name'), 'form.level' => __('madrasa.classes.level')])['form'];

        $data = [
            'name' => array_filter(['en' => $v['name_en'], 'kn' => $v['name_kn'], 'ml' => $v['name_ml']]),
            'level' => (int) $v['level'],
            'is_active' => (bool) $v['is_active'],
        ];

        $this->editingId ? MadrasaClass::findOrFail($this->editingId)->update($data) : MadrasaClass::create($data);
        $this->done();
    }

    public function saveDivision(): void
    {
        Gate::authorize('academics.manage');
        abort_unless($this->yearId, 404);

        $v = $this->validate([
            'form.class_id' => ['required', 'integer', Rule::exists('classes', 'id')],
            'form.name' => ['required', 'string', 'max:10', Rule::unique('divisions', 'name')
                ->where('academic_year_id', $this->yearId)->where('class_id', $this->form['class_id'] ?? 0)->ignore($this->editingId)],
            'form.capacity' => ['nullable', 'integer', 'min:1', 'max:500'],
        ], [], ['form.name' => __('madrasa.classes.division_name')])['form'];

        $data = ['name' => strtoupper($v['name']), 'capacity' => $v['capacity'] ?: null];

        $this->editingId
            ? Division::findOrFail($this->editingId)->update($data)
            : Division::create($data + ['academic_year_id' => $this->yearId, 'class_id' => $v['class_id']]);
        $this->done();
    }

    public function deleteDivision(int $id, AcademicService $service): void
    {
        Gate::authorize('academics.manage');

        try {
            $service->deleteDivision(Division::findOrFail($id));
            $this->toast(__('madrasa.classes.division_deleted'));
        } catch (BusinessRuleException $e) {
            $this->toast($e->getMessage(), 'danger');
        }

        unset($this->classes);
    }

    private function nextDivisionName(int $classId): string
    {
        $used = Division::query()->where('academic_year_id', $this->yearId)->where('class_id', $classId)->pluck('name')->all();

        foreach (range('A', 'Z') as $letter) {
            if (! in_array($letter, $used, true)) {
                return $letter;
            }
        }

        return '';
    }

    private function done(): void
    {
        $this->dialog = false;
        unset($this->classes);
        $this->toast(__('accounting.setup.saved'));
    }

    public function render()
    {
        return view('madrasa.academics.classes')->title(__('madrasa.classes.title'));
    }
}
