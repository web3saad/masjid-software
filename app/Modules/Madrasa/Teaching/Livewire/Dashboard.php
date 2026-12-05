<?php

namespace App\Modules\Madrasa\Teaching\Livewire;

use App\Modules\Madrasa\Academics\Models\AcademicYear;
use App\Modules\Madrasa\Teaching\Queries\TeacherDashboardQuery;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

/** The teacher's home screen: today's classes, attendance status, pending marks. */
class Dashboard extends Component
{
    public function mount(): void
    {
        Gate::authorize('madrasa.teach');
    }

    public function render()
    {
        $teacher = auth()->user()->teacher()->with('resident')->first();
        $year = AcademicYear::current();
        $data = ['teacher' => $teacher, 'year' => $year];

        if ($teacher) {
            $query = new TeacherDashboardQuery($teacher, $year, CarbonImmutable::today());

            $data += [
                'divisions' => $query->divisions(),
                'sheets' => $query->todaySheets(),
                'subjects' => $query->subjects(),
                'pendingMarks' => $query->pendingMarks(),
                'announcements' => $query->announcements(),
                'lowAttendance' => $query->lowAttendance(),
            ];
        }

        return view('madrasa.teaching.dashboard', $data)->title(__('dashboard.teacher.title'));
    }
}
