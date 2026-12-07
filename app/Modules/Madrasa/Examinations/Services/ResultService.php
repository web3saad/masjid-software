<?php

namespace App\Modules\Madrasa\Examinations\Services;

use App\Core\Audit\AuditLogger;
use App\Core\Notifications\Notifier;
use App\Core\Support\Exceptions\BusinessRuleException;
use App\Models\User;
use App\Modules\Madrasa\Academics\Models\Division;
use App\Modules\Madrasa\Examinations\Enums\ExamStatus;
use App\Modules\Madrasa\Examinations\Enums\MarkStatus;
use App\Modules\Madrasa\Examinations\Enums\ResultStatus;
use App\Modules\Madrasa\Examinations\Models\Examination;
use App\Modules\Madrasa\Examinations\Models\Mark;
use App\Modules\Madrasa\Examinations\Models\ReportCard;
use App\Modules\Madrasa\Students\Enums\EnrollmentStatus;
use Illuminate\Support\Facades\DB;

/**
 * Result calculation and publication.
 * Rules: total and percentage over all subjects (absent = 0); a student must pass every
 * subject (absent = fail in that subject); absent in every subject = "absent";
 * only students who passed are ranked, ties share a rank (1, 2, 2, 4).
 */
class ResultService
{
    public function __construct(
        private readonly ExaminationService $exams,
        private readonly AuditLogger $audit,
    ) {}

    /** @return int number of report cards computed */
    public function compute(Examination $exam, Division $division): int
    {
        $exam->loadMissing('gradeScale.bands');

        if ($exam->status !== ExamStatus::Review) {
            throw BusinessRuleException::because('madrasa.results.errors.not_review');
        }

        $subjects = $exam->examinationSubjects()->where('class_id', $division->class_id)->get();
        $enrollments = $division->enrollments()->where('status', EnrollmentStatus::Active)->get();

        if ($subjects->isEmpty() || $enrollments->isEmpty()) {
            throw BusinessRuleException::because('madrasa.results.errors.nothing');
        }

        $marks = Mark::query()->whereIn('examination_subject_id', $subjects->pluck('id'))
            ->whereIn('student_enrollment_id', $enrollments->pluck('id'))->get()
            ->groupBy('student_enrollment_id');

        $expected = $subjects->count();

        foreach ($enrollments as $e) {
            $own = $marks->get($e->id, collect());

            if ($own->count() < $expected || $own->contains(fn (Mark $m) => $m->status !== MarkStatus::Submitted)) {
                throw BusinessRuleException::because('madrasa.results.errors.marks_pending');
            }
        }

        $totalMax = $subjects->reduce(fn (string $sum, $s) => bcadd($sum, (string) $s->max_marks, 2), '0');
        $pass = $subjects->keyBy('id');
        $rows = [];

        foreach ($enrollments as $e) {
            $own = $marks->get($e->id);
            $obtained = $own->reduce(fn (string $sum, Mark $m) => bcadd($sum, (string) ($m->marks_obtained ?? '0'), 2), '0');
            $absentAll = $own->every(fn (Mark $m) => $m->is_absent);
            $failed = $own->contains(fn (Mark $m) => $m->is_absent || bccomp((string) $m->marks_obtained, (string) $pass[$m->examination_subject_id]->pass_marks, 2) < 0);
            $percentage = MarksService::percentage($obtained, $totalMax);

            $rows[$e->id] = [
                'total_max' => $totalMax,
                'total_obtained' => $obtained,
                'percentage' => $percentage,
                'grade' => $absentAll ? null : MarksService::grade($exam->gradeScale, $percentage),
                'result' => $absentAll ? ResultStatus::Absent : ($failed ? ResultStatus::Fail : ResultStatus::Pass),
                'rank' => null,
            ];
        }

        // Competition ranking among those who passed.
        $passed = collect($rows)->filter(fn ($r) => $r['result'] === ResultStatus::Pass)->sortByDesc(fn ($r) => (float) $r['total_obtained']);
        $position = 0;
        $rank = 0;
        $previous = null;

        foreach ($passed as $id => $r) {
            $position++;

            if ($previous === null || bccomp($r['total_obtained'], $previous, 2) !== 0) {
                $rank = $position;
                $previous = $r['total_obtained'];
            }

            $rows[$id]['rank'] = $rank;
        }

        DB::transaction(function () use ($exam, $rows): void {
            foreach ($rows as $enrollmentId => $row) {
                ReportCard::query()->updateOrCreate(
                    ['examination_id' => $exam->id, 'student_enrollment_id' => $enrollmentId],
                    $row + ['computed_at' => now()],
                );
            }
        });

        return count($rows);
    }

    public function publish(Examination $exam, User $actor): void
    {
        if ($exam->status !== ExamStatus::Review) {
            throw BusinessRuleException::because('madrasa.results.errors.not_review');
        }

        foreach ($this->exams->divisions($exam) as $division) {
            $active = $division->enrollments()->where('status', EnrollmentStatus::Active)->pluck('id');
            $computed = ReportCard::query()->where('examination_id', $exam->id)->whereIn('student_enrollment_id', $active)->count();

            if ($active->isNotEmpty() && $computed < $active->count()) {
                throw BusinessRuleException::because('madrasa.results.errors.not_computed', ['division' => $division->label()]);
            }
        }

        DB::transaction(function () use ($exam, $actor): void {
            $exam->reportCards()->update(['published_at' => now()]);
            $exam->update(['status' => ExamStatus::Published, 'published_by' => $actor->id, 'published_at' => now()]);
            $exam->gradeScale()->update(['is_locked' => true]);
            $this->audit->record('published', $exam);

            // Tell the teachers of the divisions that sat the exam.
            $divisionIds = $this->exams->divisions($exam)->pluck('id');
            $teachers = User::query()->where('is_active', true)->whereHas('teacher', fn ($t) => $t
                ->whereHas('classAssignments', fn ($a) => $a->whereIn('division_id', $divisionIds))
                ->orWhereHas('subjectAssignments', fn ($a) => $a->whereIn('division_id', $divisionIds)))->get();
            app(Notifier::class)->send($teachers, 'results_published', ['exam' => $exam->name], route('madrasa.results.index'), 'award');
        });
    }

    public function unpublish(Examination $exam, string $reason): void
    {
        if ($exam->status !== ExamStatus::Published) {
            throw BusinessRuleException::because('madrasa.results.errors.not_published');
        }

        if (blank($reason)) {
            throw BusinessRuleException::because('madrasa.marks.errors.reason_required');
        }

        DB::transaction(function () use ($exam, $reason): void {
            $exam->reportCards()->update(['published_at' => null]);
            $exam->update(['status' => ExamStatus::Review, 'published_by' => null, 'published_at' => null]);
            $this->audit->record('unpublished', $exam, null, null, $reason);
        });
    }
}
