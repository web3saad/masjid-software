<?php

namespace App\Modules\Reports\Jamaat;

use App\Core\Reports\Report;
use App\Models\User;
use App\Modules\Marriage\Enums\MarriageStatus;
use App\Modules\Marriage\Models\MarriageApplication;

/** Completed marriages (Jamaat marriage records) in the period. */
class MarriageRegisterReport extends Report
{
    public function key(): string
    {
        return 'marriage-register';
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
        return [__('marriages.fields.record_no'), __('marriages.fields.nikah_date'), __('marriages.groom'), __('marriages.bride'),
            __('marriages.fields.venue'), __('marriages.fields.officiant_name')];
    }

    public function rows(array $filters, User $user): array
    {
        return MarriageApplication::query()->with(['groom', 'bride'])
            ->whereIn('status', [MarriageStatus::Completed, MarriageStatus::Archived])
            ->whereNotNull('record_no')
            ->whereBetween('nikah_date', [$filters['from'], $filters['to']])
            ->orderBy('nikah_date')->get()
            ->map(fn (MarriageApplication $m) => [$m->record_no, $this->date($m->nikah_date), $m->groom?->full_name, $m->bride?->full_name, $m->venue, $m->officiant_name])
            ->all();
    }
}
