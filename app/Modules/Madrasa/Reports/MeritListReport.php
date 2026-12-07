<?php

namespace App\Modules\Madrasa\Reports;

use App\Models\User;
use App\Modules\Madrasa\Examinations\Models\ReportCard;
use App\Modules\Madrasa\Examinations\Services\MarksService;

/** Ranked students of an exam, by division. */
class MeritListReport extends MadrasaReport
{
    public function key(): string
    {
        return 'merit-list';
    }

    public function filters(): array
    {
        $exams = $this->examOptions();

        return [
            'exam' => ['type' => 'select', 'label' => __('madrasa.exams.name'), 'options' => $exams ?: ['' => '—'], 'default' => (string) array_key_first($exams)],
            'division' => ['type' => 'select', 'label' => __('madrasa.classes.division'), 'options' => $this->divisionOptions(), 'default' => ''],
        ];
    }

    public function columns(): array
    {
        return [__('madrasa.classes.division'), __('madrasa.results.rank'), __('residents.fields.full_name'), __('madrasa.results.total'), '%', __('madrasa.grades.grade')];
    }

    public function numericColumns(): array
    {
        return [1, 3, 4];
    }

    public function rows(array $filters, User $user): array
    {
        if ($filters['exam'] === '') {
            return [];
        }

        return ReportCard::query()->with(['enrollment.division.madrasaClass', 'enrollment.student.resident:id,full_name'])
            ->where('examination_id', (int) $filters['exam'])->whereNotNull('rank')
            ->whereHas('enrollment', fn ($q) => $q->whereIn('division_id', $this->divisionIds($user, $filters['division'])))
            ->get()->sortBy(fn ($c) => [$c->enrollment->division->madrasaClass->level, $c->enrollment->division->name, $c->rank])
            ->map(fn ($c) => [$c->enrollment->division->label(), $c->rank, $c->enrollment->student->resident->full_name,
                MarksService::fmt($c->total_obtained).'/'.MarksService::fmt($c->total_max), $c->percentage, $c->grade])
            ->values()->all();
    }
}
