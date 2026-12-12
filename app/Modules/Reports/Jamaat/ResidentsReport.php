<?php

namespace App\Modules\Reports\Jamaat;

use App\Core\Reports\Report;
use App\Models\User;
use App\Modules\Community\Enums\Gender;
use App\Modules\Community\Enums\ResidentStatus;
use App\Modules\Community\Models\Resident;

class ResidentsReport extends Report
{
    public function key(): string
    {
        return 'residents';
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
        return [
            'status' => ['type' => 'select', 'label' => __('common.labels.status'), 'options' => ['' => __('common.labels.all_statuses')] + ResidentStatus::options(), 'default' => 'active'],
            'gender' => ['type' => 'select', 'label' => __('residents.fields.gender'), 'options' => ['' => __('reports.filters.all')] + Gender::options(), 'default' => ''],
        ];
    }

    public function columns(): array
    {
        return [__('residents.fields.code'), __('residents.fields.full_name'), __('residents.fields.gender'), __('residents.fields.age'),
            __('residents.fields.household'), __('residents.fields.relation_to_head'), __('residents.fields.mobile'), __('common.labels.status')];
    }

    public function numericColumns(): array
    {
        return [3];
    }

    public function rows(array $filters, User $user): array
    {
        return $this->query($filters)->get()->map(fn (Resident $r) => $this->row($r))->all();
    }

    /** Only the first rows are built; the rest are counted in the database (a masjid can have thousands of residents). */
    public function preview(array $filters, User $user, int $limit): array
    {
        return [
            'rows' => $this->query($filters)->limit($limit)->get()->map(fn (Resident $r) => $this->row($r))->all(),
            'total' => $this->query($filters)->reorder()->count(),
            'totals' => null,
        ];
    }

    private function query(array $filters)
    {
        return Resident::query()->with('household:id,code')
            ->when($filters['status'] !== '', fn ($q) => $q->where('status', $filters['status']))
            ->when($filters['gender'] !== '', fn ($q) => $q->where('gender', $filters['gender']))
            ->orderBy('code');
    }

    private function row(Resident $r): array
    {
        return [$r->code, $r->full_name, $r->gender?->label(), $r->age(), $r->household?->code,
            $r->relation_to_head?->label(), $r->mobile, $r->status->label()];
    }
}
