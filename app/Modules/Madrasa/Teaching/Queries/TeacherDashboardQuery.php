<?php

namespace App\Modules\Madrasa\Teaching\Queries;

use App\Core\Settings\Settings;
use App\Modules\Events\Enums\AnnouncementAudience;
use App\Modules\Events\Models\Announcement;
use App\Modules\Madrasa\Academics\Models\AcademicYear;
use App\Modules\Madrasa\Academics\Models\Division;
use App\Modules\Madrasa\Attendance\Enums\AttendanceStatus;
use App\Modules\Madrasa\Attendance\Models\AttendanceSheet;
use App\Modules\Madrasa\Examinations\Enums\ExamStatus;
use App\Modules\Madrasa\Examinations\Models\Examination;
use App\Modules\Madrasa\Examinations\Models\ExaminationSubject;
use App\Modules\Madrasa\Students\Enums\EnrollmentStatus;
use App\Modules\Madrasa\Students\Models\StudentEnrollment;
use App\Modules\Madrasa\Teachers\Models\Teacher;
use App\Modules\Madrasa\Teachers\Models\TeacherSubjectAssignment;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The teacher's own workspace. Every query is limited to the divisions and
 * subjects this teacher is assigned to in the current academic year.
 */
final class TeacherDashboardQuery
{
    /** @var list<int> */
    public readonly array $divisionIds;

    public function __construct(
        public readonly Teacher $teacher,
        public readonly ?AcademicYear $year,
        public readonly CarbonImmutable $today,
    ) {
        $this->divisionIds = $teacher->assignedDivisionIds($year);
    }

    /** My divisions, with active student counts and whether I am the class teacher. */
    public function divisions(): Collection
    {
        if ($this->divisionIds === []) {
            return new Collection;
        }

        $classTeacherOf = $this->teacher->classAssignments()->where('is_class_teacher', true)->pluck('division_id')->all();

        // select() must come before withCount(), otherwise it discards the count column.
        return Division::query()
            ->select('divisions.*')
            ->with('madrasaClass')
            ->whereIn('divisions.id', $this->divisionIds)
            ->withCount(['enrollments as students_count' => fn ($q) => $q->where('status', EnrollmentStatus::Active)])
            ->join('classes', 'classes.id', '=', 'divisions.class_id')
            ->orderBy('classes.level')
            ->orderBy('divisions.name')
            ->get()
            ->each(fn (Division $d) => $d->setAttribute('is_class_teacher', in_array($d->id, $classTeacherOf)));
    }

    /** Today's attendance sheets for my divisions, keyed by division id. */
    public function todaySheets(): Collection
    {
        if ($this->divisionIds === []) {
            return new Collection;
        }

        return AttendanceSheet::query()
            ->whereIn('division_id', $this->divisionIds)
            ->whereDate('attendance_date', $this->today)
            ->withCount([
                'records as total_count',
                'records as present_count' => fn ($q) => $q->whereIn('status', [AttendanceStatus::Present, AttendanceStatus::Late]),
                'records as absent_count' => fn ($q) => $q->where('status', AttendanceStatus::Absent),
            ])
            ->get()
            ->keyBy('division_id');
    }

    /** My subject assignments in the current year. */
    public function subjects(): Collection
    {
        return TeacherSubjectAssignment::query()
            ->with(['subject', 'division.madrasaClass'])
            ->where('teacher_id', $this->teacher->id)
            ->whereIn('division_id', $this->divisionIds)
            ->get();
    }

    /**
     * Exams open for marks entry that include my (division, subject) pairs, with progress.
     *
     * @return list<array{exam: string, division: string, subject: string, entered: int, total: int}>
     */
    public function pendingMarks(): array
    {
        if (! $this->year || $this->divisionIds === []) {
            return [];
        }

        $exams = Examination::query()
            ->where('academic_year_id', $this->year->id)
            ->where('status', ExamStatus::MarksEntry)
            ->get();

        if ($exams->isEmpty()) {
            return [];
        }

        $assignments = $this->subjects();
        $examSubjects = ExaminationSubject::query()
            ->whereIn('examination_id', $exams->pluck('id'))
            ->whereIn('subject_id', $assignments->pluck('subject_id'))
            ->get();

        $students = StudentEnrollment::query()
            ->whereIn('division_id', $this->divisionIds)
            ->where('status', EnrollmentStatus::Active)
            ->selectRaw('division_id, COUNT(*) AS total')
            ->groupBy('division_id')
            ->toBase()
            ->pluck('total', 'division_id');

        $entered = DB::table('marks')
            ->join('student_enrollments', 'student_enrollments.id', '=', 'marks.student_enrollment_id')
            ->whereIn('marks.examination_subject_id', $examSubjects->pluck('id'))
            ->whereIn('student_enrollments.division_id', $this->divisionIds)
            ->where(fn ($q) => $q->whereNotNull('marks.marks_obtained')->orWhere('marks.is_absent', true))
            ->selectRaw('marks.examination_subject_id, student_enrollments.division_id, COUNT(*) AS total')
            ->groupBy('marks.examination_subject_id', 'student_enrollments.division_id')
            ->get();

        $rows = [];

        foreach ($exams as $exam) {
            foreach ($assignments as $assignment) {
                $examSubject = $examSubjects->first(fn ($es) => $es->examination_id === $exam->id
                    && $es->class_id === $assignment->division->class_id
                    && $es->subject_id === $assignment->subject_id);

                if (! $examSubject) {
                    continue;
                }

                $done = (int) ($entered->first(fn ($e) => (int) $e->examination_subject_id === $examSubject->id
                    && (int) $e->division_id === $assignment->division_id)->total ?? 0);

                $rows[] = [
                    'exam' => $exam->name,
                    'division' => $assignment->division->label(),
                    'subject' => $assignment->subject->name,
                    'entered' => $done,
                    'total' => (int) ($students[$assignment->division_id] ?? 0),
                ];
            }
        }

        return $rows;
    }

    public function announcements(int $limit = 5): Collection
    {
        return Announcement::query()->visibleTo(AnnouncementAudience::Teachers)->limit($limit)->get();
    }

    /**
     * Students in my divisions below the low-attendance threshold over the last 30 days.
     *
     * @return list<array{name: string, division: string, percentage: float, attended: int, total: int}>
     */
    public function lowAttendance(int $limit = 8): array
    {
        if ($this->divisionIds === []) {
            return [];
        }

        $threshold = (float) app(Settings::class)->get('madrasa.low_attendance_threshold', 75);

        $rows = DB::table('attendance')
            ->join('student_enrollments', 'student_enrollments.id', '=', 'attendance.student_enrollment_id')
            ->whereIn('student_enrollments.division_id', $this->divisionIds)
            ->where('student_enrollments.status', EnrollmentStatus::Active->value)
            ->where('attendance.attendance_date', '>=', $this->today->subDays(29)->toDateString())
            ->groupBy('attendance.student_enrollment_id')
            ->selectRaw('attendance.student_enrollment_id AS enrollment_id, COUNT(*) AS total')
            ->selectRaw('SUM(attendance.status IN (?, ?)) AS attended', [AttendanceStatus::Present->value, AttendanceStatus::Late->value])
            ->havingRaw('COUNT(*) >= 3 AND SUM(attendance.status IN (?, ?)) * 100 / COUNT(*) < ?', [AttendanceStatus::Present->value, AttendanceStatus::Late->value, $threshold])
            ->orderByRaw('SUM(attendance.status IN (?, ?)) / COUNT(*)', [AttendanceStatus::Present->value, AttendanceStatus::Late->value])
            ->limit($limit)
            ->get();

        if ($rows->isEmpty()) {
            return [];
        }

        $enrollments = StudentEnrollment::query()
            ->with(['student.resident', 'division.madrasaClass'])
            ->whereIn('id', $rows->pluck('enrollment_id'))
            ->get()
            ->keyBy('id');

        return $rows->map(function ($row) use ($enrollments) {
            $enrollment = $enrollments[$row->enrollment_id];

            return [
                'name' => $enrollment->student->resident->displayName(),
                'division' => $enrollment->division->label(),
                'percentage' => round($row->attended / $row->total * 100, 1),
                'attended' => (int) $row->attended,
                'total' => (int) $row->total,
            ];
        })->all();
    }
}
