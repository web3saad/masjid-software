<?php

namespace App\Modules\Madrasa\Teaching\Livewire;

use App\Modules\Madrasa\Academics\Models\AcademicYear;
use App\Modules\Madrasa\Examinations\Enums\ExamStatus;
use App\Modules\Madrasa\Examinations\Models\Examination;
use App\Modules\Madrasa\Teachers\Models\TeacherSubjectAssignment;
use App\Modules\Madrasa\Teaching\Queries\TeacherDashboardQuery;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

/** The teacher's divisions, with quick links to attendance, students and open marks entry. */
class MyClasses extends Component
{
    public function mount(): void
    {
        Gate::authorize('madrasa.teach');
    }

    public function render()
    {
        $teacher = auth()->user()->teacher;
        $year = AcademicYear::current();
        $divisions = collect();
        $subjects = collect();
        $exams = collect();

        if ($teacher && $year) {
            $query = new TeacherDashboardQuery($teacher, $year, CarbonImmutable::today());
            $divisions = $query->divisions();
            $subjects = TeacherSubjectAssignment::query()->with('subject')->where('teacher_id', $teacher->id)
                ->whereIn('division_id', $divisions->pluck('id'))->get()->groupBy('division_id');
            $exams = Examination::query()->where('academic_year_id', $year->id)->where('status', ExamStatus::MarksEntry)->orderBy('starts_on')->get();
        }

        return view('madrasa.teaching.my-classes', compact('teacher', 'year', 'divisions', 'subjects', 'exams'))
            ->title(__('nav.madrasa.my_classes'));
    }
}
