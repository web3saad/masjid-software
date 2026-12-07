<?php

namespace App\Modules\Madrasa\Http;

use App\Modules\Madrasa\Examinations\Models\Mark;
use App\Modules\Madrasa\Examinations\Models\ReportCard;
use App\Modules\Madrasa\Teaching\TeacherScope;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** Printable report card (?locale=en|kn|ml). Teachers see only published cards of their divisions. */
class ReportCardController
{
    public function __invoke(Request $request, ReportCard $reportCard): View
    {
        $reportCard->load(['examination.academicYear', 'enrollment.division.madrasaClass', 'enrollment.student.resident']);
        $user = $request->user();

        if (! $user->can('exams.manage')) {
            abort_unless($reportCard->published_at !== null
                && TeacherScope::allowsDivision($user, 'exams.manage', $reportCard->enrollment->division_id), 403);
        }

        $exam = $reportCard->examination;
        $subjects = $exam->examinationSubjects()->with('subject')->where('class_id', $reportCard->enrollment->division->class_id)->get()
            ->sortBy('subject.sort_order')->values();
        $marks = Mark::query()->whereIn('examination_subject_id', $subjects->pluck('id'))
            ->where('student_enrollment_id', $reportCard->student_enrollment_id)->get()->keyBy('examination_subject_id');

        $attendance = $reportCard->enrollment->attendance()
            ->whereBetween('attendance_date', [$exam->academicYear->starts_on, $exam->ends_on])
            ->selectRaw("COUNT(*) AS total, SUM(status IN ('present', 'late')) AS attended")->toBase()->first();

        return view('madrasa.print.report-card', [
            'card' => $reportCard,
            'exam' => $exam,
            'subjects' => $subjects,
            'marks' => $marks,
            'attendance' => $attendance,
        ]);
    }
}
