<?php

namespace App\Modules\Reports\Http;

use App\Core\Audit\AuditLogger;
use App\Core\Export\CsvExport;
use App\Core\Reports\ReportRegistry;
use Illuminate\Http\Request;

/** CSV download or printable (Save as PDF) version of a report, with the same filters as on screen. */
class ReportDownloadController
{
    public function __invoke(Request $request, ReportRegistry $registry, string $report, string $format)
    {
        $found = $registry->find($report);
        abort_unless($found !== null, 404);
        abort_unless($request->user()->can($found->permission()), 403);

        $filters = $found->resolveFilters((array) $request->query('f', []));
        $rows = $found->rows($filters, $request->user());
        $totals = $rows ? $found->totals($rows) : null;

        if ($format === 'csv') {
            return CsvExport::download('report-'.$report, $found->columns(), $totals ? [...$rows, $totals] : $rows);
        }

        app(AuditLogger::class)->record('exported', null, null, ['export' => 'report-'.$report, 'format' => 'print']);

        return view('reports.print', [
            'report' => $found,
            'filters' => $filters,
            'rows' => $rows,
            'totals' => $totals,
            'numeric' => $found->numericColumns(),
        ]);
    }
}
