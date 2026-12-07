<?php

namespace App\Modules\Reports\Jamaat;

use App\Core\Reports\Report;
use App\Models\User;
use App\Modules\Registry\Models\DeathRecord;

class DeathRegisterReport extends Report
{
    public function key(): string
    {
        return 'death-register';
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
        return [__('registry.fields.registration_no'), __('residents.fields.full_name'), __('residents.fields.age'), __('registry.fields.date_of_death'),
            __('registry.fields.place_of_death'), __('registry.fields.burial_place'), __('residents.fields.household')];
    }

    public function rows(array $filters, User $user): array
    {
        return DeathRecord::query()->with('resident.household:id,code')
            ->whereBetween('date_of_death', [$filters['from'], $filters['to']])
            ->orderBy('date_of_death')->get()
            ->map(fn (DeathRecord $d) => [$d->registration_no, $d->resident?->full_name,
                $d->resident?->date_of_birth ? (int) $d->resident->date_of_birth->diffInYears($d->date_of_death) : '',
                $this->date($d->date_of_death), $d->place_of_death, $d->burial_place, $d->resident?->household?->code])
            ->all();
    }
}
