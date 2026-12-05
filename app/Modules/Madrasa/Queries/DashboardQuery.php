<?php

namespace App\Modules\Madrasa\Queries;

use App\Core\Audit\AuditLog;
use App\Modules\Madrasa\Academics\Models\AcademicYear;
use App\Modules\Madrasa\Academics\Models\Division;
use App\Modules\Madrasa\Academics\Models\MadrasaClass;
use App\Modules\Madrasa\Attendance\Enums\AttendanceStatus;
use App\Modules\Madrasa\Attendance\Models\Attendance;
use App\Modules\Madrasa\Attendance\Models\AttendanceSheet;
use App\Modules\Madrasa\Examinations\Enums\ExamStatus;
use App\Modules\Madrasa\Examinations\Enums\ResultStatus;
use App\Modules\Madrasa\Examinations\Models\Examination;
use App\Modules\Madrasa\Students\Enums\EnrollmentStatus;
use App\Modules\Madrasa\Students\Models\Student;
use App\Modules\Madrasa\Students\Models\StudentEnrollment;
use App\Modules\Madrasa\Teachers\Enums\TeacherStatus;
use App\Modules\Madrasa\Teachers\Models\Teacher;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

/**
 * Madrasa overview for admins, scoped to the current academic year.
 */
final class DashboardQuery
{
    public function __construct(
        public readonly ?AcademicYear $year,
        public readonly CarbonImmutable $today,
    ) {}

    /**
     * @return array<string, int|float|null>
     */
    public function stats(): array
    {
        $divisionIds = $this->divisionIds();

        return [
            'students' => Student::query()->active()->count(),
            'teachers' => Teacher::query()->where('status', TeacherStatus::Active)->count(),
            'classes' => MadrasaClass::query()->where('is_active', true)->count(),
            'divisions' => count($divisionIds),
            'enrolled' => $this->year
                ? StudentEnrollment::query()->where('academic_year_id', $this->year->id)->where('status', EnrollmentStatus::Active)->count()
                : 0,
            'divisions_marked_today' => $divisionIds === [] ? 0 : AttendanceSheet::query()
                ->whereIn('division_id', $divisionIds)
                ->whereDate('attendance_date', $this->today)
                ->distinct()
                ->count('division_id'),
        ] + $this->attendanceToday();
    }

    /**
     * @return array{present: int, absent: int, leave: int, late: int, marked: int, percentage: ?float}
     */
    public function attendanceToday(): array
    {
        $counts = Attendance::query()
            ->whereDate('attendance_date', $this->today)
            ->selectRaw('status, COUNT(*) AS total')
            ->groupBy('status')
            ->toBase()
            ->pluck('total', 'status');

        $present = (int) ($counts[AttendanceStatus::Present->value] ?? 0);
        $late = (int) ($counts[AttendanceStatus::Late->value] ?? 0);
        $marked = (int) $counts->sum();

        return [
            'present' => $present + $late,
            'absent' => (int) ($counts[AttendanceStatus::Absent->value] ?? 0),
            'leave' => (int) ($counts[AttendanceStatus::Leave->value] ?? 0),
            'late' => $late,
            'marked' => $marked,
            'percentage' => $marked > 0 ? round(($present + $late) / $marked * 100, 1) : null,
        ];
    }

    /**
     * Active enrollments per class (for the distribution chart).
     *
     * @return array{labels: list<string>, data: list<int>}
     */
    public function classDistribution(): array
    {
        if (! $this->year) {
            return ['labels' => [], 'data' => []];
        }

        $counts = StudentEnrollment::query()
            ->join('divisions', 'divisions.id', '=', 'student_enrollments.division_id')
            ->where('student_enrollments.academic_year_id', $this->year->id)
            ->where('student_enrollments.status', EnrollmentStatus::Active->value)
            ->selectRaw('divisions.class_id, COUNT(*) AS total')
            ->groupBy('divisions.class_id')
            ->toBase()
            ->pluck('total', 'class_id');

        $classes = MadrasaClass::query()->whereIn('id', $counts->keys())->orderBy('level')->get();

        return [
            'labels' => $classes->map(fn (MadrasaClass $c) => $c->name)->all(),
            'data' => $classes->map(fn (MadrasaClass $c) => (int) $counts[$c->id])->all(),
        ];
    }

    /**
     * Daily attendance % for the last 14 days (null on days without attendance).
     *
     * @return array{labels: list<string>, data: list<?float>}
     */
    public function attendanceTrend(int $days = 14): array
    {
        $start = $this->today->subDays($days - 1);

        $rows = Attendance::query()
            ->whereBetween('attendance_date', [$start->toDateString(), $this->today->toDateString()])
            ->selectRaw('attendance_date, SUM(status IN (?, ?)) AS attended, COUNT(*) AS total', [AttendanceStatus::Present->value, AttendanceStatus::Late->value])
            ->groupBy('attendance_date')
            ->toBase()
            ->get()
            ->keyBy(fn ($row) => substr((string) $row->attendance_date, 0, 10));

        $labels = [];
        $data = [];

        for ($day = $start; $day->lte($this->today); $day = $day->addDay()) {
            $row = $rows->get($day->toDateString());
            $labels[] = $day->translatedFormat('d M');
            $data[] = $row && $row->total > 0 ? round($row->attended / $row->total * 100, 1) : null;
        }

        return ['labels' => $labels, 'data' => $data];
    }

    /** Divisions of the current year with no attendance sheet today. */
    public function divisionsNotMarkedToday(int $limit = 8): Collection
    {
        if (! $this->year) {
            return new Collection;
        }

        return Division::query()
            ->with('madrasaClass')
            ->where('academic_year_id', $this->year->id)
            ->whereDoesntHave('attendanceSheets', fn ($q) => $q->whereDate('attendance_date', $this->today))
            ->join('classes', 'classes.id', '=', 'divisions.class_id')
            ->orderBy('classes.level')
            ->orderBy('divisions.name')
            ->select('divisions.*')
            ->limit($limit)
            ->get();
    }

    public function upcomingExams(int $limit = 5): Collection
    {
        if (! $this->year) {
            return new Collection;
        }

        return Examination::query()
            ->where('academic_year_id', $this->year->id)
            ->whereIn('status', [ExamStatus::Scheduled, ExamStatus::MarksEntry, ExamStatus::Review])
            ->whereDate('ends_on', '>=', $this->today)
            ->orderBy('starts_on')
            ->limit($limit)
            ->get();
    }

    public function recentResults(int $limit = 5): Collection
    {
        return Examination::query()
            ->where('status', ExamStatus::Published)
            ->withCount([
                'reportCards',
                'reportCards as passed_count' => fn ($q) => $q->where('result', ResultStatus::Pass),
            ])
            ->latest('published_at')
            ->limit($limit)
            ->get();
    }

    public function recentActivity(int $limit = 8): Collection
    {
        return AuditLog::query()
            ->with('user')
            ->whereIn('auditable_type', ['student', 'teacher', 'attendance', 'mark', 'examination', 'report_card'])
            ->latest('id')
            ->limit($limit)
            ->get();
    }

    /**
     * @return list<int>
     */
    private function divisionIds(): array
    {
        return $this->year
            ? Division::query()->where('academic_year_id', $this->year->id)->pluck('id')->map(fn ($id) => (int) $id)->all()
            : [];
    }
}
