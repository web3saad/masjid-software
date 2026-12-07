<?php

namespace App\Modules\Madrasa\Attendance\Services;

use App\Core\Audit\AuditLogger;
use App\Core\Settings\Settings;
use App\Core\Support\Exceptions\BusinessRuleException;
use App\Models\User;
use App\Modules\Madrasa\Academics\Enums\AcademicYearStatus;
use App\Modules\Madrasa\Academics\Models\Division;
use App\Modules\Madrasa\Attendance\Enums\AttendanceStatus;
use App\Modules\Madrasa\Attendance\Models\Attendance;
use App\Modules\Madrasa\Attendance\Models\AttendanceSheet;
use App\Modules\Madrasa\Students\Enums\EnrollmentStatus;
use App\Modules\Madrasa\Teaching\TeacherScope;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Attendance rules: never for a future date; teachers only for their own divisions;
 * past the edit window (madrasa.attendance_edit_days, default same day) a change
 * needs attendance.correct and is audit-logged with a reason.
 */
class AttendanceService
{
    public function __construct(
        private readonly Settings $settings,
        private readonly AuditLogger $audit,
    ) {}

    /** ok | future | not_assigned | closed_year | window */
    public function access(User $user, Division $division, CarbonImmutable $date): string
    {
        $division->loadMissing('academicYear');

        if ($date->isAfter(CarbonImmutable::today())) {
            return 'future';
        }

        if ($division->academicYear->status === AcademicYearStatus::Closed) {
            return 'closed_year';
        }

        if (! TeacherScope::allowsDivision($user, 'attendance.correct', $division->id)) {
            return 'not_assigned';
        }

        return $this->withinWindow($date) || $user->can('attendance.correct') ? 'ok' : 'window';
    }

    public function withinWindow(CarbonImmutable $date): bool
    {
        $days = (int) $this->settings->get('madrasa.attendance_edit_days', 0);

        return $date->greaterThanOrEqualTo(CarbonImmutable::today()->subDays($days));
    }

    /** Correcting a sheet outside the edit window requires a reason. */
    public function needsReason(CarbonImmutable $date, ?AttendanceSheet $sheet): bool
    {
        return $sheet !== null && ! $this->withinWindow($date);
    }

    /**
     * @param  array<int, string>  $statuses  enrollment id => status
     * @param  array<int, string|null>  $remarks  enrollment id => remark
     */
    public function save(User $user, Division $division, CarbonImmutable $date, int $session, array $statuses, array $remarks = [], ?string $reason = null): AttendanceSheet
    {
        $access = $this->access($user, $division, $date);

        if ($access !== 'ok') {
            throw BusinessRuleException::because('madrasa.attendance.errors.'.$access);
        }

        $sessions = max(1, (int) $this->settings->get('madrasa.sessions_per_day', 1));

        if ($session < 1 || $session > $sessions) {
            throw BusinessRuleException::because('madrasa.attendance.errors.session');
        }

        $enrollmentIds = $division->enrollments()->where('status', EnrollmentStatus::Active)->pluck('id')->all();
        $missing = array_diff($enrollmentIds, array_keys(array_filter($statuses, fn ($s) => AttendanceStatus::tryFrom((string) $s) !== null)));

        if ($missing !== []) {
            throw BusinessRuleException::because('madrasa.attendance.errors.incomplete', ['count' => count($missing)]);
        }

        $existing = AttendanceSheet::query()->where('division_id', $division->id)
            ->whereDate('attendance_date', $date)->where('session', $session)->first();

        if ($this->needsReason($date, $existing) && blank($reason)) {
            throw BusinessRuleException::because('madrasa.attendance.errors.reason_required');
        }

        return DB::transaction(function () use ($user, $division, $date, $session, $statuses, $remarks, $reason, $existing, $enrollmentIds): AttendanceSheet {
            $sheet = $existing ?? AttendanceSheet::create([
                'division_id' => $division->id,
                'attendance_date' => $date->toDateString(),
                'session' => $session,
                'marked_by' => $user->id,
            ]);
            $sheet->update(['submitted_at' => now()]);

            $before = $existing ? $sheet->records()->pluck('status', 'student_enrollment_id')->map(fn ($s) => $s instanceof AttendanceStatus ? $s->value : $s)->all() : [];
            $changes = [];

            foreach ($enrollmentIds as $id) {
                $status = (string) $statuses[$id];
                $remark = trim((string) ($remarks[$id] ?? '')) ?: null;

                Attendance::query()->updateOrCreate(
                    ['attendance_sheet_id' => $sheet->id, 'student_enrollment_id' => $id],
                    ['attendance_date' => $date->toDateString(), 'session' => $session, 'status' => $status, 'remarks' => $remark],
                );

                if ($existing && ($before[$id] ?? null) !== $status) {
                    $changes[$id] = ['from' => $before[$id] ?? null, 'to' => $status];
                }
            }

            if ($changes !== []) {
                $this->audit->record('updated', $sheet, ['changes' => array_map(fn ($c) => $c['from'], $changes)], ['changes' => array_map(fn ($c) => $c['to'], $changes)], $reason);
            }

            return $sheet;
        });
    }
}
