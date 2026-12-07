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
    public const PREVIEW_LIMIT = 500;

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

    #[Computed]
    public function rows(): array
    {
        return $this->report->rows($this->report->resolveFilters($this->filters), auth()->user());
    }

    public function updatedFilters(): void
    {
        $this->filters = $this->report->resolveFilters($this->filters);
        unset($this->rows);
    }

    public function render()
    {
        $report = $this->report;
        $rows = $this->rows;

        return view('reports.viewer', [
            'report' => $report,
            'preview' => array_slice($rows, 0, self::PREVIEW_LIMIT),
            'total' => count($rows),
            'totals' => $rows ? $report->totals($rows) : null,
            'numeric' => $report->numericColumns(),
            'back' => $report->group() === 'jamaat' ? route('jamaat.reports') : route('madrasa.reports'),
        ])->title($report->title());
    }
}
