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

    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $data  academic_year_id, name, type, grade_scale_id, starts_on, ends_on
     * @param  list<int>  $classIds  classes sitting the exam; their class subjects and marks are copied
     */
    public function create(array $data, array $classIds): Examination
    {
        return DB::transaction(function () use ($data, $classIds): Examination {
            $exam = Examination::create($data + ['status' => ExamStatus::Draft]);
            $this->syncClasses($exam, $classIds);

            return $exam;
        });
    }

    /** @param list<int> $classIds */
    public function update(Examination $exam, array $data, array $classIds): void
    {
        if (! in_array($exam->status, [ExamStatus::Draft, ExamStatus::Scheduled], true)) {
            throw BusinessRuleException::because('madrasa.exams.errors.not_editable');
        }

        DB::transaction(function () use ($exam, $data, $classIds): void {
            $exam->update($data);
            $this->syncClasses($exam, $classIds);
        });
    }

    /** @param list<int> $classIds */
    private function syncClasses(Examination $exam, array $classIds): void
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
                ExaminationSubject::query()->firstOrCreate(
                    ['examination_id' => $exam->id, 'class_id' => $classId, 'subject_id' => $cs->subject_id],
                    ['max_marks' => $cs->max_marks, 'pass_marks' => $cs->pass_marks],
                );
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
