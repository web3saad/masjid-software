<?php

namespace App\Modules\Madrasa\Livewire\Academics;

use App\Core\Livewire\Concerns\HasToasts;
use App\Core\Support\Exceptions\BusinessRuleException;
use App\Modules\Madrasa\Academics\Models\GradeScale;
use App\Modules\Madrasa\Academics\Services\AcademicService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Grade bands (A+, A, …) by percentage. A scale used by a published result is locked. */
class GradeScales extends Component
{
    use HasToasts;

    #[Url(as: 'scale')]
    public ?int $scaleId = null;

    public array $bands = [];

    public string $newScaleName = '';

    public function mount(): void
    {
        Gate::authorize('academics.manage');
        $this->scaleId ??= GradeScale::query()->orderByDesc('is_default')->value('id');
        $this->loadBands();
    }

    public function updatedScaleId(): void
    {
        $this->loadBands();
    }

    #[Computed]
    public function scales(): array
    {
        return GradeScale::query()->orderByDesc('is_default')->orderBy('name')->pluck('name', 'id')->all();
    }

    #[Computed]
    public function scale(): ?GradeScale
    {
        return $this->scaleId ? GradeScale::find($this->scaleId) : null;
    }

    public function addBand(): void
    {
        $this->bands[] = ['grade' => '', 'min_percentage' => '', 'max_percentage' => '', 'is_passing' => true];
    }

    public function removeBand(int $i): void
    {
        unset($this->bands[$i]);
        $this->bands = array_values($this->bands);
    }

    public function save(AcademicService $service): void
    {
        Gate::authorize('academics.manage');
        abort_unless($this->scale, 404);

        $this->validate([
            'bands' => ['required', 'array', 'min:2'],
            'bands.*.grade' => ['required', 'string', 'max:5', 'distinct'],
            'bands.*.min_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'bands.*.max_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'bands.*.is_passing' => ['boolean'],
        ]);

        try {
            $service->saveBands($this->scale, $this->bands);
            $this->toast(__('accounting.setup.saved'));
            $this->loadBands();
        } catch (BusinessRuleException $e) {
            $this->toast($e->getMessage(), 'danger');
        }
    }

    public function createScale(): void
    {
        Gate::authorize('academics.manage');
        $this->validate(['newScaleName' => ['required', 'string', 'max:60']], [], ['newScaleName' => __('common.labels.name')]);

        $copyFrom = $this->scale;
        $scale = GradeScale::create(['name' => $this->newScaleName, 'is_default' => false, 'is_locked' => false]);
        foreach ($copyFrom?->bands ?? [] as $band) {
            $scale->bands()->create($band->only(['grade', 'min_percentage', 'max_percentage', 'is_passing', 'sort_order']));
        }

        $this->newScaleName = '';
        $this->scaleId = $scale->id;
        unset($this->scales, $this->scale);
        $this->loadBands();
    }

    public function makeDefault(): void
    {
        Gate::authorize('academics.manage');
        GradeScale::query()->update(['is_default' => false]);
        $this->scale?->update(['is_default' => true]);
        unset($this->scales, $this->scale);
    }

    private function loadBands(): void
    {
        unset($this->scale);
        $this->bands = $this->scale?->bands()->orderBy('sort_order')->get()->map(fn ($b) => [
            'grade' => $b->grade,
            'min_percentage' => (float) $b->min_percentage,
            'max_percentage' => (float) $b->max_percentage,
            'is_passing' => (bool) $b->is_passing,
        ])->all() ?? [];
    }

    public function render()
    {
        return view('madrasa.academics.grades')->title(__('madrasa.grades.title'));
    }
}
