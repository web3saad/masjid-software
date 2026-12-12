<?php

namespace App\Modules\Reports\Livewire;

use App\Core\Reports\Report;
use App\Core\Reports\ReportRegistry;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/** On-screen preview of one report, with its filters and CSV / print buttons. */
class Viewer extends Component
{
    /** Rows shown on screen; downloads include everything. */
    public const PREVIEW_LIMIT = 200;

    #[Locked]
    public string $reportKey;

    #[Url(as: 'f')]
    public array $filters = [];

    public function mount(string $report, ReportRegistry $registry): void
    {
        $found = $registry->find($report);
        abort_unless($found !== null, 404);
        abort_unless(auth()->user()->can($found->permission()), 403);

        $this->reportKey = $report;
        $this->filters = $found->resolveFilters($this->filters);
    }

    #[Computed]
    public function report(): Report
    {
        return app(ReportRegistry::class)->find($this->reportKey);
    }

    /** @return array{rows: list<list<mixed>>, total: int, totals: list<mixed>|null} */
    #[Computed]
    public function preview(): array
    {
        return $this->report->preview($this->report->resolveFilters($this->filters), auth()->user(), self::PREVIEW_LIMIT);
    }

    public function updatedFilters(): void
    {
        $this->filters = $this->report->resolveFilters($this->filters);
        unset($this->preview);
    }

    public function render()
    {
        $report = $this->report;
        $page = $this->preview;

        return view('reports.viewer', [
            'report' => $report,
            'preview' => $page['rows'],
            'total' => $page['total'],
            'totals' => $page['totals'],
            'numeric' => $report->numericColumns(),
            'back' => $report->group() === 'jamaat' ? route('jamaat.reports') : route('madrasa.reports'),
        ])->title($report->title());
    }
}
