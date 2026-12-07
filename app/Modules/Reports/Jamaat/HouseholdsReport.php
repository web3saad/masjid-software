<?php

namespace App\Modules\Reports\Jamaat;

use App\Core\Reports\Report;
use App\Models\User;
use App\Modules\Community\Enums\HouseholdStatus;
use App\Modules\Community\Models\Household;

class HouseholdsReport extends Report
{
    public function key(): string
    {
        return 'households';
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
        return ['status' => ['type' => 'select', 'label' => __('common.labels.status'), 'options' => ['' => __('common.labels.all_statuses')] + HouseholdStatus::options(), 'default' => 'active']];
    }

    public function columns(): array
    {
        return [__('households.fields.code'), __('households.fields.house_name'), __('households.fields.head'), __('households.fields.area'),
            __('households.fields.mobile'), __('reports.columns.members'), __('households.fields.monthly_contribution'), __('common.labels.status')];
    }

    public function numericColumns(): array
    {
        return [5, 6];
    }

    public function rows(array $filters, User $user): array
    {
        return Household::query()->with(['head:id,full_name', 'area'])->withCount('members')
            ->when($filters['status'] !== '', fn ($q) => $q->where('status', $filters['status']))
            ->orderBy('code')->get()
            ->map(fn (Household $h) => [$h->code, $h->house_name, $h->head?->full_name, $h->area?->name, $h->mobile,
                $h->members_count, $h->monthly_contribution !== null ? money($h->monthly_contribution, false) : '', $h->status->label()])
            ->all();
    }
}
