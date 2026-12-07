<?php

namespace App\Modules\Reports\Jamaat;

use App\Core\Reports\Report;
use App\Models\User;
use App\Modules\Welfare\Models\WelfareRequest;

/** Welfare requests in the period. Confidential applicants are hidden without welfare.confidential. */
class WelfareReport extends Report
{
    public function key(): string
    {
        return 'welfare';
    }

    public function group(): string
    {
        return 'jamaat';
    }

    public function permission(): string
    {
        return 'jamaat.reports';
    }

    public function filters(): array
    {
        $range = $this->dateRange();
        $range['from']['default'] = now()->startOfYear()->toDateString();

        return $range;
    }

    public function columns(): array
    {
        return [__('welfare.fields.request_no'), __('common.labels.date'), __('welfare.fields.applicant'), __('common.labels.category'),
            __('welfare.fields.requested_amount'), __('welfare.fields.approved_amount'), __('welfare.fields.paid_amount'), __('common.labels.status')];
    }

    public function numericColumns(): array
    {
        return [4, 5, 6];
    }

    public function rows(array $filters, User $user): array
    {
        $confidential = $user->can('welfare.confidential');

        return WelfareRequest::query()->with('applicant:id,full_name')->withSum('payments', 'amount')
            ->whereBetween('created_at', [$filters['from'].' 00:00:00', $filters['to'].' 23:59:59'])
            ->orderBy('created_at')->get()
            ->map(fn (WelfareRequest $w) => [
                $w->request_no, $this->date($w->created_at),
                $w->is_confidential && ! $confidential ? __('welfare.fields.is_confidential') : $w->applicant?->full_name,
                $w->category->label(), money($w->requested_amount, false),
                $w->approved_amount !== null ? money($w->approved_amount, false) : '',
                money($w->payments_sum_amount ?? '0', false), $w->status->label(),
            ])->all();
    }
}
