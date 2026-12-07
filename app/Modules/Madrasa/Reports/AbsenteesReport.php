<?php

namespace App\Modules\Madrasa\Reports;

use App\Models\User;
use App\Modules\Madrasa\Attendance\Models\Attendance;

/** Students marked absent (or on leave) on a date. */
class AbsenteesReport extends MadrasaReport
{
    public function key(): string
    {
        return 'absentees';
    }

    public function filters(): array
    {
        return [
            'date' => ['type' => 'date', 'label' => __('common.labels.date'), 'default' => now()->toDateString()],
            'division' => ['type' => 'select', 'label' => __('madrasa.classes.division'), 'options' => $this->divisionOptions(), 'default' => ''],
        ];
    }

    public function columns(): array
    {
        return [__('madrasa.classes.division'), __('madrasa.students.roll'), __('residents.fields.full_name'), __('common.labels.status'),
            __('madrasa.attendance.remark'), __('madrasa.students.guardian_mobile')];
    }

    public function rows(array $filters, User $user): array
    {
        return Attendance::query()->with(['enrollment.division.madrasaClass', 'enrollment.student.resident:id,full_name'])
            ->whereDate('attendance_date', $filters['date'])->whereIn('status', ['absent', 'leave'])
            ->whereHas('enrollment', fn ($q) => $q->whereIn('division_id', $this->divisionIds($user, $filters['division'])))
            ->get()->sortBy(fn ($a) => [$a->enrollment->division->madrasaClass->level, $a->enrollment->division->name, $a->enrollment->roll_number])
            ->map(fn ($a) => [$a->enrollment->division->label(), $a->enrollment->roll_number, $a->enrollment->student->resident->full_name,
                $a->status->label(), $a->remarks, $a->enrollment->student->guardian_mobile])
            ->values()->all();
    }
}
