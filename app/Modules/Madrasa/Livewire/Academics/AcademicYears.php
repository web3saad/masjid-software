<?php

namespace App\Modules\Madrasa\Livewire\Academics;

use App\Core\Livewire\Concerns\HasToasts;
use App\Core\Support\Exceptions\BusinessRuleException;
use App\Modules\Madrasa\Academics\Models\AcademicYear;
use App\Modules\Madrasa\Academics\Services\AcademicService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;

class AcademicYears extends Component
{
    use HasToasts;

    public bool $creating = false;

    public string $name = '';

    public string $starts_on = '';

    public string $ends_on = '';

    public mixed $rollingInto = false;

    public ?int $rollFrom = null;

    public function mount(): void
    {
        Gate::authorize('academics.manage');
    }

    #[Computed]
    public function years(): Collection
    {
        return AcademicYear::query()->withCount(['divisions', 'enrollments'])->orderByDesc('starts_on')->get();
    }

    public function openCreate(): void
    {
        $last = AcademicYear::query()->orderByDesc('ends_on')->first();
        $start = $last ? $last->ends_on->copy()->addDay() : now()->startOfMonth();

        $this->name = $start->year.'-'.substr((string) ($start->year + 1), -2);
        $this->starts_on = $start->toDateString();
        $this->ends_on = $start->copy()->addYear()->subDay()->toDateString();
        $this->resetValidation();
        $this->creating = true;
    }

    public function create(AcademicService $service): void
    {
        Gate::authorize('academics.manage');
        $v = $this->validate([
            'name' => ['required', 'string', 'max:20', Rule::unique('academic_years', 'name')],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after:starts_on'],
        ], [], ['name' => __('madrasa.years.name')]);

        $service->createYear($v['name'], $v['starts_on'], $v['ends_on']);
        $this->creating = false;
        unset($this->years);
        $this->toast(__('madrasa.years.created'));
    }

    public function makeCurrent(int $id, AcademicService $service): void
    {
        Gate::authorize('academics.manage');
        $this->attempt(fn () => $service->setCurrent(AcademicYear::findOrFail($id)), __('madrasa.years.made_current'));
    }

    public function close(int $id, AcademicService $service): void
    {
        Gate::authorize('academics.manage');
        $this->attempt(fn () => $service->closeYear(AcademicYear::findOrFail($id)), __('madrasa.years.closed'));
    }

    public function openRollOver(int $id): void
    {
        $this->rollingInto = $id;
        $this->rollFrom = AcademicYear::query()->whereKeyNot($id)->orderByDesc('starts_on')->value('id');
    }

    public function rollOver(AcademicService $service): void
    {
        Gate::authorize('academics.manage');
        $this->validate(['rollFrom' => ['required', 'integer', Rule::exists('academic_years', 'id')]]);

        try {
            $counts = $service->rollOver(AcademicYear::findOrFail($this->rollFrom), AcademicYear::findOrFail((int) $this->rollingInto));
            $this->rollingInto = false;
            $this->toast(__('madrasa.years.rolled_over', $counts));
        } catch (BusinessRuleException $e) {
            $this->toast($e->getMessage(), 'danger');
        }

        unset($this->years);
    }

    private function attempt(callable $action, string $message): void
    {
        try {
            $action();
            $this->toast($message);
        } catch (BusinessRuleException $e) {
            $this->toast($e->getMessage(), 'danger');
        }

        unset($this->years);
    }

    public function render()
    {
        return view('madrasa.academics.years')->title(__('madrasa.years.title'));
    }
}
