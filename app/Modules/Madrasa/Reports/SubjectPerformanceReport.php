<?php

namespace App\Modules\Madrasa\Reports;

use App\Models\User;
use App\Modules\Madrasa\Academics\Models\Division;
use App\Modules\Madrasa\Examinations\Models\ExaminationSubject;
use App\Modules\Madrasa\Examinations\Services\MarksService;
use Illuminate\Support\Facades\DB;

/** Per division and subject: students, average, highest, pass count and pass rate. */
class SubjectPerformanceReport extends MadrasaReport
{
    public function key(): string
    {
        return 'subject-performance';
    }

    public function filters(): array
    {
        $exams = $this->examOptions();

        return ['exam' => ['type' => 'select', 'label' => __('madrasa.exams.name'), 'options' => $exams ?: ['' => '—'], 'default' => (string) array_key_first($exams)]];
    }

    public function columns(): array
    {
        return [__('madrasa.classes.division'), __('madrasa.subjects.subject'), __('reports.columns.students'), __('reports.columns.average'),
            __('reports.columns.highest'), __('reports.columns.passed'), __('reports.columns.pass_rate')];
    }

    public function numericColumns(): array
    {
        return [2, 3, 4, 5, 6];
    }

    public function rows(array $filters, User $user): array
    {
        if ($filters['exam'] === '') {
            return [];
        }

        $subjects = ExaminationSubject::query()->with('subject')->where('examination_id', (int) $filters['exam'])->get()->keyBy('id');
        $divisions = Division::query()->with('madrasaClass')->whereIn('id', $this->divisionIds($user))->get()->keyBy('id');

        return DB::table('marks')
            ->join('student_enrollments', 'student_enrollments.id', '=', 'marks.student_enrollment_id')
            ->join('examination_subjects', 'examination_subjects.id', '=', 'marks.examination_subject_id')
            ->whereIn('marks.examination_subject_id', $subjects->keys())
            ->whereIn('student_enrollments.division_id', $divisions->keys())
            ->selectRaw('student_enrollments.division_id AS d, marks.examination_subject_id AS es, COUNT(*) AS n,
                AVG(CASE WHEN marks.is_absent = 0 THEN marks.marks_obtained END) AS avg_marks, MAX(marks.marks_obtained) AS top,
                SUM(marks.is_absent = 0 AND marks.marks_obtained >= examination_subjects.pass_marks) AS passed')
            ->groupBy('student_enrollments.division_id', 'marks.examination_subject_id')->get()
            ->sortBy(fn ($r) => [$divisions[$r->d]->madrasaClass->level, $divisions[$r->d]->name, $subjects[$r->es]->subject->sort_order])
            ->map(fn ($r) => [$divisions[$r->d]->label(), $subjects[$r->es]->subject->name, (int) $r->n,
                $r->avg_marks !== null ? number_format((float) $r->avg_marks, 1) : '', MarksService::fmt($r->top), (int) $r->passed, $this->percent((int) $r->passed, (int) $r->n)])
            ->values()->all();
    }
}
