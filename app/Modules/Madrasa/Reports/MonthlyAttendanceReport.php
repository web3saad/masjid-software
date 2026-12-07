<?php

namespace App\Modules\Madrasa\Reports;

use App\Models\User;
use App\Modules\Madrasa\Students\Models\StudentEnrollment;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** Per-student attendance counts for one month. */
class MonthlyAttendanceReport extends MadrasaReport
{
    public function key(): string
    {
        return 'monthly-attendance';
    }

    public function filters(): array
    {
        return [
            'month' => ['type' => 'month', 'label' => __('reports.filters.month'), 'default' => now()->format('Y-m')],
            'division' => ['type' => 'select', 'label' => __('madrasa.classes.division'), 'options' => $this->divisionOptions(), 'default' => ''],
        ];
    }

    public function columns(): array
    {
        return [__('madrasa.classes.division'), __('madrasa.students.roll'), __('residents.fields.full_name'), __('enums.attendance_status.present'),
            __('enums.attendance_status.late'), __('enums.attendance_status.absent'), __('enums.attendance_status.leave'), __('reports.columns.days'), '%'];
    }

    public function numericColumns(): array
    {
        return [3, 4, 5, 6, 7, 8];
    }

    public function rows(array $filters, User $user): array
    {
        $start = CarbonImmutable::createFromFormat('!Y-m', $filters['month']);
        $enrollments = StudentEnrollment::query()->with(['division.madrasaClass', 'student.resident:id,full_name'])
            ->whereIn('division_id', $this->divisionIds($user, $filters['division']))->get();

        $counts = DB::table('attendance')->whereIn('student_enrollment_id', $enrollments->pluck('id'))
            ->whereBetween('attendance_date', [$start->toDateString(), $start->endOfMonth()->toDateString()])
            ->selectRaw('student_enrollment_id AS e, status, COUNT(*) AS n')->groupBy('student_enrollment_id', 'status')->get()
            ->groupBy('e')->map(fn ($g) => $g->pluck('n', 'status'));

        return $enrollments->filter(fn ($e) => $counts->has($e->id) || $e->status->value === 'active')
            ->sortBy(fn ($e) => [$e->division->madrasaClass->level, $e->division->name, $e->roll_number])
            ->map(function ($e) use ($counts) {
                $c = $counts->get($e->id, collect());
                [$p, $l, $a, $v] = [(int) ($c['present'] ?? 0), (int) ($c['late'] ?? 0), (int) ($c['absent'] ?? 0), (int) ($c['leave'] ?? 0)];
                $total = $p + $l + $a + $v;

                return [$e->division->label(), $e->roll_number, $e->student->resident->full_name, $p, $l, $a, $v, $total, $this->percent($p + $l, $total)];
            })->values()->all();
    }
}
