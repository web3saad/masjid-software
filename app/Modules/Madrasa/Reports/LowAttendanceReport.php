<?php

namespace App\Modules\Madrasa\Reports;

use App\Core\Settings\Settings;
use App\Models\User;
use App\Modules\Madrasa\Students\Models\StudentEnrollment;
use Illuminate\Support\Facades\DB;

/** Active students below the low-attendance threshold (setting) this academic year. */
class LowAttendanceReport extends MadrasaReport
{
    public function key(): string
    {
        return 'low-attendance';
    }

    public function filters(): array
    {
        return ['division' => ['type' => 'select', 'label' => __('madrasa.classes.division'), 'options' => $this->divisionOptions(), 'default' => '']];
    }

    public function description(): string
    {
        return __('reports.items.low-attendance.description', ['threshold' => (int) app(Settings::class)->get('madrasa.low_attendance_threshold', 75)]);
    }

    public function columns(): array
    {
        return [__('madrasa.classes.division'), __('madrasa.students.roll'), __('residents.fields.full_name'), __('reports.columns.attended'),
            __('reports.columns.days'), '%', __('madrasa.students.guardian_mobile')];
    }

    public function numericColumns(): array
    {
        return [3, 4, 5];
    }

    public function rows(array $filters, User $user): array
    {
        $threshold = (int) app(Settings::class)->get('madrasa.low_attendance_threshold', 75);
        $enrollments = StudentEnrollment::query()->with(['division.madrasaClass', 'student.resident:id,full_name'])
            ->whereIn('division_id', $this->divisionIds($user, $filters['division']))->where('status', 'active')->get()->keyBy('id');

        return DB::table('attendance')->whereIn('student_enrollment_id', $enrollments->keys())
            ->selectRaw("student_enrollment_id AS e, COUNT(*) AS total, SUM(status IN ('present', 'late')) AS attended")
            ->groupBy('student_enrollment_id')->get()
            ->filter(fn ($r) => $r->total >= 3 && $r->attended * 100 / $r->total < $threshold)
            ->sortBy(fn ($r) => $r->attended / $r->total)
            ->map(function ($r) use ($enrollments) {
                $e = $enrollments[$r->e];

                return [$e->division->label(), $e->roll_number, $e->student->resident->full_name, (int) $r->attended, (int) $r->total,
                    $this->percent((int) $r->attended, (int) $r->total), $e->student->guardian_mobile];
            })->values()->all();
    }
}
