<?php

namespace App\Modules\Madrasa\Academics\Services;

use App\Core\Audit\AuditLogger;
use App\Core\Support\Exceptions\BusinessRuleException;
use App\Modules\Madrasa\Academics\Enums\AcademicYearStatus;
use App\Modules\Madrasa\Academics\Models\AcademicYear;
use App\Modules\Madrasa\Academics\Models\ClassSubject;
use App\Modules\Madrasa\Academics\Models\Division;
use App\Modules\Madrasa\Academics\Models\GradeScale;
use App\Modules\Madrasa\Students\Models\StudentEnrollment;
use Illuminate\Support\Facades\DB;

/** Academic years, class structure, subjects per class and grade scales. */
class AcademicService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function createYear(string $name, string $startsOn, string $endsOn): AcademicYear
    {
        return AcademicYear::create([
            'name' => $name,
            'starts_on' => $startsOn,
            'ends_on' => $endsOn,
            'is_current' => null,
            'status' => AcademicYearStatus::Planning,
        ]);
    }

    /** Only one year is current; making a year current also activates it. */
    public function setCurrent(AcademicYear $year): void
    {
        if ($year->status === AcademicYearStatus::Closed) {
            throw BusinessRuleException::because('madrasa.errors.year_closed');
        }

        DB::transaction(function () use ($year): void {
            AcademicYear::query()->whereKeyNot($year->id)->where('is_current', true)->update(['is_current' => null]);
            $year->update(['is_current' => true, 'status' => AcademicYearStatus::Active]);
        });

        $this->audit->record('updated', $year, null, ['is_current' => true]);
    }

    public function closeYear(AcademicYear $year): void
    {
        if (StudentEnrollment::query()->where('academic_year_id', $year->id)->where('status', 'active')->exists()) {
            throw BusinessRuleException::because('madrasa.errors.year_has_active_students');
        }

        $year->update(['status' => AcademicYearStatus::Closed, 'is_current' => null]);
        $this->audit->record('closed', $year);
    }

    /**
     * Copies divisions and class subjects from one year to another, skipping ones that already exist.
     *
     * @return array{divisions: int, subjects: int}
     */
    public function rollOver(AcademicYear $from, AcademicYear $to): array
    {
        if ($from->is($to)) {
            throw BusinessRuleException::because('madrasa.errors.same_year');
        }

        return DB::transaction(function () use ($from, $to): array {
            $divisions = 0;
            foreach ($from->divisions()->get() as $division) {
                $copy = Division::query()->firstOrCreate(
                    ['academic_year_id' => $to->id, 'class_id' => $division->class_id, 'name' => $division->name],
                    ['capacity' => $division->capacity],
                );
                $divisions += (int) $copy->wasRecentlyCreated;
            }

            $subjects = 0;
            foreach ($from->classSubjects()->get() as $cs) {
                $copy = ClassSubject::query()->firstOrCreate(
                    ['academic_year_id' => $to->id, 'class_id' => $cs->class_id, 'subject_id' => $cs->subject_id],
                    ['max_marks' => $cs->max_marks, 'pass_marks' => $cs->pass_marks, 'sort_order' => $cs->sort_order],
                );
                $subjects += (int) $copy->wasRecentlyCreated;
            }

            return ['divisions' => $divisions, 'subjects' => $subjects];
        });
    }

    public function deleteDivision(Division $division): void
    {
        if ($division->enrollments()->exists() || $division->classAssignments()->exists() || $division->subjectAssignments()->exists()) {
            throw BusinessRuleException::because('madrasa.errors.division_in_use');
        }

        $division->delete();
    }

    /** Subjects taught in a class this year, with the marks used by examinations. */
    public function setClassSubject(int $yearId, int $classId, int $subjectId, string $maxMarks, string $passMarks, int $sortOrder = 0): ClassSubject
    {
        if ((float) $passMarks > (float) $maxMarks) {
            throw BusinessRuleException::because('madrasa.errors.pass_above_max');
        }

        return ClassSubject::query()->updateOrCreate(
            ['academic_year_id' => $yearId, 'class_id' => $classId, 'subject_id' => $subjectId],
            ['max_marks' => $maxMarks, 'pass_marks' => $passMarks, 'sort_order' => $sortOrder],
        );
    }

    /**
     * Replaces a grade scale's bands. Locked scales (used by a published result) cannot change.
     *
     * @param  list<array{grade: string, min_percentage: numeric, max_percentage: numeric, is_passing: bool}>  $bands
     */
    public function saveBands(GradeScale $scale, array $bands): void
    {
        if ($scale->is_locked) {
            throw BusinessRuleException::because('madrasa.errors.scale_locked');
        }

        $sorted = collect($bands)->sortByDesc(fn ($b) => (float) $b['min_percentage'])->values();

        foreach ($sorted as $i => $band) {
            if ((float) $band['min_percentage'] > (float) $band['max_percentage']) {
                throw BusinessRuleException::because('madrasa.errors.band_range', ['grade' => $band['grade']]);
            }

            $next = $sorted[$i + 1] ?? null;
            if ($next && (float) $next['max_percentage'] >= (float) $band['min_percentage']) {
                throw BusinessRuleException::because('madrasa.errors.band_overlap', ['grade' => $band['grade']]);
            }
        }

        DB::transaction(function () use ($scale, $sorted): void {
            $scale->bands()->delete();

            foreach ($sorted as $i => $band) {
                $scale->bands()->create([
                    'grade' => $band['grade'],
                    'min_percentage' => $band['min_percentage'],
                    'max_percentage' => $band['max_percentage'],
                    'is_passing' => (bool) $band['is_passing'],
                    'sort_order' => $i,
                ]);
            }
        });

        $this->audit->record('updated', $scale, null, ['bands' => $sorted->pluck('grade')->all()]);
    }
}
