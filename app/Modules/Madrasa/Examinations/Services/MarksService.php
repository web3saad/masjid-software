<?php

namespace App\Modules\Madrasa\Examinations\Services;

use App\Core\Audit\AuditLogger;
use App\Core\Support\Exceptions\BusinessRuleException;
use App\Models\User;
use App\Modules\Madrasa\Academics\Models\Division;
use App\Modules\Madrasa\Academics\Models\GradeScale;
use App\Modules\Madrasa\Examinations\Enums\ExamStatus;
use App\Modules\Madrasa\Examinations\Enums\MarkStatus;
use App\Modules\Madrasa\Examinations\Models\ExaminationSubject;
use App\Modules\Madrasa\Examinations\Models\Mark;
use App\Modules\Madrasa\Students\Enums\EnrollmentStatus;
use App\Modules\Madrasa\Teachers\Models\TeacherSubjectAssignment;
use Illuminate\Support\Facades\DB;

/**
 * Marks entry for one subject of one division: save drafts, submit (locks), unlock with a reason.
 * Teachers may enter marks only for subjects they teach in that division.
 */
class MarksService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function mayEnter(User $user, ExaminationSubject $es, Division $division): bool
    {
        if ($division->class_id !== $es->class_id || $division->academic_year_id !== $es->examination->academic_year_id) {
            return false;
        }

        if ($user->can('exams.manage')) {
            return true;
        }

        $teacher = $user->teacher;

        return $user->can('marks.enter') && $teacher !== null && TeacherSubjectAssignment::query()
            ->where('teacher_id', $teacher->id)
            ->where('division_id', $division->id)
            ->where('subject_id', $es->subject_id)
            ->exists();
    }

    /** none | draft | submitted — for the active students of the division. */
    public function status(ExaminationSubject $es, Division $division): string
    {
        $enrollmentIds = $division->enrollments()->where('status', EnrollmentStatus::Active)->pluck('id');
        $marks = Mark::query()->where('examination_subject_id', $es->id)->whereIn('student_enrollment_id', $enrollmentIds)->get(['status']);

        if ($marks->isEmpty()) {
            return 'none';
        }

        return $marks->count() === $enrollmentIds->count() && $marks->every(fn (Mark $m) => $m->status === MarkStatus::Submitted) ? 'submitted' : 'draft';
    }

    /**
     * @param  array<int, array{marks?: string|int|float|null, absent?: bool, remarks?: string|null}>  $rows  keyed by enrollment id
     */
    public function save(User $user, ExaminationSubject $es, Division $division, array $rows, bool $submit = false): void
    {
        $es->loadMissing('examination.gradeScale.bands');

        if ($es->examination->status !== ExamStatus::MarksEntry) {
            throw BusinessRuleException::because('madrasa.marks.errors.not_open');
        }

        if (! $this->mayEnter($user, $es, $division)) {
            throw BusinessRuleException::because('madrasa.marks.errors.not_assigned');
        }

        if ($this->status($es, $division) === 'submitted') {
            throw BusinessRuleException::because('madrasa.marks.errors.locked');
        }

        $enrollmentIds = $division->enrollments()->where('status', EnrollmentStatus::Active)->pluck('id')->all();
        $max = (string) $es->max_marks;

        foreach ($enrollmentIds as $id) {
            $row = $rows[$id] ?? [];
            $absent = (bool) ($row['absent'] ?? false);
            $value = $row['marks'] ?? null;
            $value = $value === '' ? null : $value;

            if (! $absent && $value !== null && (! is_numeric($value) || bccomp((string) $value, '0', 2) < 0 || bccomp((string) $value, $max, 2) > 0)) {
                throw BusinessRuleException::because('madrasa.marks.errors.range', ['max' => self::fmt($max)]);
            }

            if ($submit && ! $absent && $value === null) {
                throw BusinessRuleException::because('madrasa.marks.errors.incomplete');
            }
        }

        DB::transaction(function () use ($user, $es, $division, $rows, $submit, $enrollmentIds): void {
            foreach ($enrollmentIds as $id) {
                $row = $rows[$id] ?? [];
                $absent = (bool) ($row['absent'] ?? false);
                $value = ($row['marks'] ?? null) === '' ? null : ($row['marks'] ?? null);

                if (! $submit && ! $absent && $value === null && blank($row['remarks'] ?? null)) {
                    continue; // nothing entered yet for this student
                }

                $obtained = $absent || $value === null ? null : bcadd((string) $value, '0', 2);

                Mark::query()->updateOrCreate(
                    ['examination_subject_id' => $es->id, 'student_enrollment_id' => $id],
                    [
                        'marks_obtained' => $obtained,
                        'is_absent' => $absent,
                        'grade' => $obtained !== null ? self::grade($es->examination->gradeScale, self::percentage($obtained, (string) $es->max_marks)) : null,
                        'remarks' => trim((string) ($row['remarks'] ?? '')) ?: null,
                        'status' => $submit ? MarkStatus::Submitted : MarkStatus::Draft,
                        'entered_by' => $user->id,
                    ],
                );
            }

            if ($submit) {
                $this->audit->record('submitted', $es, null, ['division_id' => $division->id]);
            }
        });
    }

    public function unlock(User $user, ExaminationSubject $es, Division $division, string $reason): void
    {
        if (! $user->can('marks.unlock')) {
            throw BusinessRuleException::because('madrasa.marks.errors.cannot_unlock');
        }

        $es->loadMissing('examination');

        // Teachers reopen only the subjects they teach; exam managers may reopen any.
        if (! $this->mayEnter($user, $es, $division)) {
            throw BusinessRuleException::because('madrasa.marks.errors.cannot_unlock');
        }

        if (in_array($es->examination->status, [ExamStatus::Published, ExamStatus::Archived], true)) {
            throw BusinessRuleException::because('madrasa.marks.errors.published');
        }

        if (blank($reason)) {
            throw BusinessRuleException::because('madrasa.marks.errors.reason_required');
        }

        $enrollmentIds = $division->enrollments()->pluck('id');
        Mark::query()->where('examination_subject_id', $es->id)->whereIn('student_enrollment_id', $enrollmentIds)->update(['status' => MarkStatus::Draft]);
        $this->audit->record('unlocked', $es, ['status' => 'submitted'], ['status' => 'draft', 'division_id' => $division->id], $reason);
    }

    /** Marks for display: 45.50 → "45.5", 40.00 → "40". */
    public static function fmt(string|int|float|null $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        $s = number_format((float) $value, 2, '.', '');

        return str_contains($s, '.') ? rtrim(rtrim($s, '0'), '.') : $s;
    }

    /** Percentage to 2 decimals (half-up). */
    public static function percentage(string $obtained, string $max): string
    {
        if (bccomp($max, '0', 2) <= 0) {
            return '0.00';
        }

        return bcdiv(bcadd(bcdiv(bcmul($obtained, '100', 6), $max, 6), '0.005', 6), '1', 2);
    }

    /** The band whose range contains the percentage; on a gap, the highest band below it. */
    public static function grade(GradeScale $scale, string $percentage): ?string
    {
        $bands = $scale->relationLoaded('bands') ? $scale->bands : $scale->bands()->get();

        $match = $bands->first(fn ($b) => bccomp($percentage, (string) $b->min_percentage, 2) >= 0 && bccomp($percentage, (string) $b->max_percentage, 2) <= 0)
            ?? $bands->filter(fn ($b) => bccomp($percentage, (string) $b->min_percentage, 2) >= 0)->sortByDesc(fn ($b) => (float) $b->min_percentage)->first();

        return $match?->grade;
    }
}
