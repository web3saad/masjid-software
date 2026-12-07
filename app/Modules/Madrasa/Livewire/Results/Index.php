<?php

namespace App\Modules\Madrasa\Livewire\Results;

use App\Modules\Madrasa\Academics\Models\AcademicYear;
use App\Modules\Madrasa\Examinations\Enums\ExamStatus;
use App\Modules\Madrasa\Examinations\Models\Examination;
use App\Modules\Madrasa\Examinations\Services\ExaminationService;
use App\Modules\Madrasa\Teaching\TeacherScope;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

/** Exams with results (in review or published), each with links to its divisions' mark sheets. */
class Index extends Component
{
    public function mount(): void
    {
        Gate::authorize('madrasa.reports');
    }

    public function render(ExaminationService $service)
    {
        $scope = TeacherScope::divisionIds(auth()->user(), 'exams.manage');
        $exams = Examination::query()->with('academicYear:id,name')
            ->whereIn('status', [ExamStatus::Review, ExamStatus::Published, ExamStatus::Archived])
            ->when(! auth()->user()->can('exams.manage'), fn ($q) => $q->where('academic_year_id', AcademicYear::current()?->id))
            ->orderByDesc('starts_on')->limit(30)->get()
            ->map(fn (Examination $x) => [
                'exam' => $x,
                'divisions' => $service->divisions($x)->filter(fn ($d) => $scope === null || in_array($d->id, $scope, true))->values(),
            ])
            ->filter(fn ($row) => $row['divisions']->isNotEmpty());

        return view('madrasa.results.index', ['rows' => $exams])->title(__('madrasa.results.title'));
    }
}
