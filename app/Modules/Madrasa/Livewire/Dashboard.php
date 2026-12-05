<?php

namespace App\Modules\Madrasa\Livewire;

use App\Modules\Madrasa\Academics\Models\AcademicYear;
use App\Modules\Madrasa\Queries\DashboardQuery;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

/** Madrasa overview for Jamaat admins. */
class Dashboard extends Component
{
    public function mount(): void
    {
        Gate::authorize('madrasa.dashboard');
    }

    public function render()
    {
        $query = new DashboardQuery(AcademicYear::current(), CarbonImmutable::today());
        $distribution = $query->classDistribution();
        $trend = $query->attendanceTrend();

        return view('madrasa.dashboard', [
            'year' => $query->year,
            'stats' => $query->stats(),
            'notMarked' => $query->divisionsNotMarkedToday(),
            'upcomingExams' => $query->upcomingExams(),
            'recentResults' => $query->recentResults(),
            'activity' => $query->recentActivity(),
            'distributionChart' => [
                'type' => 'bar',
                'labels' => $distribution['labels'],
                'datasets' => [['label' => __('dashboard.madrasa.students'), 'data' => $distribution['data'], 'color' => 'brand']],
            ],
            'trendChart' => [
                'type' => 'line',
                'labels' => $trend['labels'],
                'datasets' => [['label' => __('dashboard.madrasa.attendance_percentage'), 'data' => $trend['data'], 'color' => 'gold']],
            ],
            'hasTrend' => collect($trend['data'])->filter(fn ($v) => $v !== null)->isNotEmpty(),
        ])->title(__('dashboard.madrasa.title'));
    }
}
