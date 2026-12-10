<?php

namespace App\Modules\Madrasa\Examinations\Services;

use App\Core\Audit\AuditLogger;
use App\Core\Support\Exceptions\BusinessRuleException;
use App\Modules\Madrasa\Academics\Models\ClassSubject;
use App\Modules\Madrasa\Academics\Models\Division;
use App\Modules\Madrasa\Examinations\Enums\ExamStatus;
use App\Modules\Madrasa\Examinations\Models\Examination;
use App\Modules\Madrasa\Examinations\Models\ExaminationSubject;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Examination set-up and status flow:
 * draft → scheduled → marks_entry ⇄ review → published (via ResultService) → archived.
 */
class ExaminationService
{
    /** Manual transitions. Publishing and un-publishing go through ResultService. */
    public const TRANSITIONS = [
        'draft' => ['scheduled'],
        'scheduled' => ['draft', 'marks_entry'],
        'marks_entry' => ['review'],
        'review' => ['marks_entry'],
        'published' => ['archived'],
        'archived' => [],
    ];

    /** Marks a new exam subject starts with until the exam form sets them. */
    public const DEFAULT_MAX = '100';

    public const DEFAULT_PASS = '40';

    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $data  academic_year_id, name, type, grade_scale_id, starts_on, ends_on
     * @param  list<int>  $classIds  classes sitting the exam; their class subjects are copied
     * @param  array<string, array{max_marks: numeric, pass_marks: numeric}>  $marks  "{classId}_{subjectId}" => this exam's marks
     */
    public function create(array $data, array $classIds, array $marks = []): Examination
    {
        return DB::transaction(function () use ($data, $classIds, $marks): Examination {
            $exam = Examination::create($data + ['status' => ExamStatus::Draft]);
            $this->syncClasses($exam, $classIds, $marks);

            return $exam;
        });
    }

    /**
     * @param  list<int>  $classIds
     * @param  array<string, array{max_marks: numeric, pass_marks: numeric}>  $marks
     */
    public function update(Examination $exam, array $data, array $classIds, array $marks = []): void
    {
        if (! in_array($exam->status, [ExamStatus::Draft, ExamStatus::Scheduled], true)) {
            throw BusinessRuleException::because('madrasa.exams.errors.not_editable');
        }

        DB::transaction(function () use ($exam, $data, $classIds, $marks): void {
            $exam->update($data);
            $this->syncClasses($exam, $classIds, $marks);
        });
    }

    /**
     * Exam subjects follow the classes' subjects; max and pass marks are set per exam.
     * A subject with no marks given keeps its current marks; a new one starts from the stored class default.
     *
     * @param  list<int>  $classIds
     * @param  array<string, array{max_marks: numeric, pass_marks: numeric}>  $marks
     */
    private function syncClasses(Examination $exam, array $classIds, array $marks): void
    {
        $classIds = array_values(array_unique(array_map('intval', $classIds)));

        if ($classIds === []) {
            throw BusinessRuleException::because('madrasa.exams.errors.no_classes');
        }

        // Classes removed from the exam: drop their subjects, unless marks exist.
        $removed = $exam->examinationSubjects()->whereNotIn('class_id', $classIds);

        if ((clone $removed)->whereHas('marks')->exists()) {
            throw BusinessRuleException::because('madrasa.exams.errors.has_marks');
        }

        $removed->delete();

        foreach ($classIds as $classId) {
            $subjects = ClassSubject::query()->where('academic_year_id', $exam->academic_year_id)->where('class_id', $classId)->get();

            if ($subjects->isEmpty()) {
                throw BusinessRuleException::because('madrasa.exams.errors.class_without_subjects');
            }

            foreach ($subjects as $cs) {
                $es = ExaminationSubject::query()->firstOrNew(
                    ['examination_id' => $exam->id, 'class_id' => $classId, 'subject_id' => $cs->subject_id],
                );
                $given = $marks[$classId.'_'.$cs->subject_id] ?? null;

                if ($given !== null) {
                    if ((float) $given['pass_marks'] > (float) $given['max_marks']) {
                        throw BusinessRuleException::because('madrasa.errors.pass_above_max');
                    }
                    $es->fill(['max_marks' => $given['max_marks'], 'pass_marks' => $given['pass_marks']]);
                } elseif (! $es->exists) {
                    $es->fill(['max_marks' => $cs->max_marks ?? self::DEFAULT_MAX, 'pass_marks' => $cs->pass_marks ?? self::DEFAULT_PASS]);
                }

                $es->save();
            }
        }
    }

    /** @return list<string> */
    public function nextStatuses(Examination $exam): array
    {
        return self::TRANSITIONS[$exam->status->value] ?? [];
    }

    public function transition(Examination $exam, ExamStatus $to): void
    {
        if (! in_array($to->value, $this->nextStatuses($exam), true)) {
            throw BusinessRuleException::because('madrasa.exams.errors.transition');
        }

        $from = $exam->status;
        $exam->update(['status' => $to]);
        $this->audit->record('updated', $exam, ['status' => $from->value], ['status' => $to->value]);
    }

    /** Divisions sitting this exam: the exam year's divisions of the exam's classes. */
    public function divisions(Examination $exam): Collection
    {
        $classIds = $exam->examinationSubjects()->distinct()->pluck('class_id');

        return Division::query()->with('madrasaClass')
            ->where('academic_year_id', $exam->academic_year_id)
            ->whereIn('class_id', $classIds)
            ->get()
            ->sortBy(fn (Division $d) => [$d->madrasaClass->level, $d->name])
            ->values();
    }
}
