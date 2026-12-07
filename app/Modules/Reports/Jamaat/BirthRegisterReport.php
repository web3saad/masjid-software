<?php

namespace App\Modules\Reports\Jamaat;

use App\Core\Reports\Report;
use App\Models\User;
use App\Modules\Registry\Models\BirthRecord;

class BirthRegisterReport extends Report
{
    public function key(): string
    {
        return 'birth-register';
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
        return [__('registry.fields.registration_no'), __('residents.fields.full_name'), __('residents.fields.gender'), __('residents.fields.date_of_birth'),
            __('residents.fields.father_name'), __('residents.fields.mother_name'), __('residents.fields.household'), __('registry.fields.registered_on')];
    }

    public function rows(array $filters, User $user): array
    {
        return BirthRecord::query()->with(['child', 'father:id,full_name', 'mother:id,full_name', 'household:id,code'])
            ->whereBetween('registered_on', [$filters['from'], $filters['to']])
            ->orderBy('registered_on')->get()
            ->map(fn (BirthRecord $b) => [$b->registration_no, $b->child?->full_name, $b->child?->gender?->label(), $this->date($b->child?->date_of_birth),
                $b->father?->full_name ?? $b->child?->father_name, $b->mother?->full_name ?? $b->child?->mother_name, $b->household?->code, $this->date($b->registered_on)])
            ->all();
    }
}
