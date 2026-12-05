<?php

namespace App\Modules\Jamaat\Livewire;

use App\Core\Support\Period;
use App\Modules\Jamaat\Queries\DashboardQuery;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

class Dashboard extends Component
{
    #[Url(except: 'this_month')]
    public string $period = 'this_month';

    #[Url(except: '')]
    public string $from = '';

    #[Url(except: '')]
    public string $to = '';

    #[Url(except: 'monthly')]
    public string $chart = 'monthly';

    public function mount(): void
    {
        Gate::authorize('jamaat.dashboard');

        if (! in_array($this->period, Period::OPTIONS, true)) {
            $this->period = 'this_month';
        }
    }

    public function updatedPeriod(): void
    {
        if (! in_array($this->period, Period::OPTIONS, true)) {
            $this->period = 'this_month';
        }

        if ($this->period !== 'custom') {
            $this->reset('from', 'to');
        }

        $this->resetValidation();
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['from', 'to'], true) && $this->from !== '' && $this->to !== '') {
            $this->validate([
                'from' => ['required', 'date_format:Y-m-d'],
                'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
            ]);
        }

        if ($property === 'chart') {
            $this->chart = in_array($this->chart, ['monthly', 'yearly'], true) ? $this->chart : 'monthly';
        }
    }

    #[Computed]
    public function query(): DashboardQuery
    {
        [$from, $to] = Period::range($this->period, $this->from, $this->to);

        return new DashboardQuery($from, $to);
    }

    #[Computed]
    public function chartConfig(): array
    {
        $series = $this->chart === 'yearly' ? $this->query->yearlySeries() : $this->query->monthlySeries();

        return [
            'type' => 'bar',
            'money' => true,
            'labels' => $series['labels'],
            'datasets' => [
                ['label' => __('dashboard.jamaat.income'), 'data' => $series['income'], 'color' => 'brand'],
                ['label' => __('dashboard.jamaat.expenses'), 'data' => $series['expense'], 'color' => 'gold'],
            ],
        ];
    }

    /**
     * Shortcuts to screens that exist. Modules not built yet don't show a button.
     *
     * @return list<array{label: string, route: string, icon: string}>
     */
    #[Computed]
    public function quickActions(): array
    {
        $candidates = [
            ['label' => 'dashboard.quick.register_household', 'route' => 'jamaat.households.create', 'icon' => 'house', 'can' => 'households.manage'],
            ['label' => 'dashboard.quick.register_resident', 'route' => 'jamaat.residents.create', 'icon' => 'user-plus', 'can' => 'residents.manage'],
            ['label' => 'dashboard.quick.record_income', 'route' => 'jamaat.accounts.income.create', 'icon' => 'trending-up', 'can' => 'accounts.record'],
            ['label' => 'dashboard.quick.record_expense', 'route' => 'jamaat.accounts.expenses.create', 'icon' => 'trending-down', 'can' => 'accounts.record'],
            ['label' => 'dashboard.quick.new_marriage', 'route' => 'jamaat.marriages.create', 'icon' => 'heart-handshake', 'can' => 'marriage.manage'],
            ['label' => 'dashboard.quick.add_user', 'route' => 'admin.users.create', 'icon' => 'user-cog', 'can' => 'users.manage'],
        ];

        return array_values(array_filter($candidates, fn ($a) => Route::has($a['route']) && Gate::allows($a['can'])));
    }

    public function render()
    {
        $query = $this->query;

        return view('jamaat.dashboard', [
            'stats' => $query->stats(),
            'funds' => $query->fundBalances(),
            'transactions' => $query->recentTransactions(),
            'residents' => $query->recentResidents(),
            'events' => $query->upcomingEvents(),
            'activity' => $query->recentActivity(),
            'rangeLabel' => $query->from->translatedFormat('d M Y').' – '.$query->to->translatedFormat('d M Y'),
        ])->title(__('dashboard.jamaat.title'));
    }
}
