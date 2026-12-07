<?php

namespace App\Modules\Reports\Jamaat;

use App\Core\Reports\Report;
use App\Models\User;
use App\Modules\Accounting\Enums\DueStatus;
use App\Modules\Community\Models\Household;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/** Households with unpaid monthly contributions. */
class OutstandingContributionsReport extends Report
{
    public function key(): string
    {
        return 'outstanding-contributions';
    }

    public function group(): string
    {
        return 'jamaat';
    }

    public function permission(): string
    {
        return 'jamaat.reports';
    }

    public function columns(): array
    {
        return [__('households.fields.code'), __('households.fields.head'), __('households.fields.mobile'),
            __('reports.columns.months_due'), __('reports.columns.oldest'), __('reports.columns.outstanding')];
    }

    public function numericColumns(): array
    {
        return [3, 5];
    }

    public function rows(array $filters, User $user): array
    {
        $dues = DB::table('contribution_dues')->where('masjid_id', tenant_id())
            ->whereIn('status', [DueStatus::Due->value, DueStatus::Partial->value])
            ->selectRaw('household_id, COUNT(*) AS n, MIN(period) AS oldest, SUM(amount_due - amount_paid) AS outstanding')
            ->groupBy('household_id')->orderByDesc('outstanding')->get();

        $households = Household::query()->with('head:id,full_name')->whereIn('id', $dues->pluck('household_id'))->get()->keyBy('id');

        return $dues->map(fn ($d) => [
            $households[$d->household_id]->code ?? '', $households[$d->household_id]?->head?->full_name, $households[$d->household_id]->mobile ?? '',
            (int) $d->n, Carbon::parse($d->oldest)->format('M Y'), money($d->outstanding, false),
        ])->all();
    }

    public function totals(array $rows): ?array
    {
        return [__('reports.total'), '', '', array_sum(array_column($rows, 3)), '',
            money(array_reduce($rows, fn ($c, $r) => bcadd($c, str_replace(',', '', $r[5]), 2), '0'), false)];
    }
}
