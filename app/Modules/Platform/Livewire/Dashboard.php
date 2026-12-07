<?php

namespace App\Modules\Platform\Livewire;

use App\Modules\Platform\Enums\MasjidStatus;
use App\Modules\Platform\Models\Masjid;
use App\Modules\Platform\Models\SubscriptionPayment;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;

/** Platform overview: how many masjids, who pays, who is about to lapse. */
class Dashboard extends Component
{
    public function render()
    {
        $today = CarbonImmutable::today();
        $soon = $today->addDays((int) config('platform.remind_days'));
        $paying = fn (Builder $q) => $q->where('status', MasjidStatus::Active)->whereNotNull('paid_until')->whereDate('paid_until', '>=', $today);

        $stats = [
            'total' => Masjid::query()->count(),
            'trial' => Masjid::query()->where('status', MasjidStatus::Trial)->whereDate('trial_ends_at', '>=', $today)->count(),
            'paying' => $paying(Masjid::query())->count(),
            'mrr' => (string) $paying(Masjid::query())->join('plans', 'plans.id', '=', 'masjids.plan_id')->sum('plans.price_monthly'),
            'collected' => (string) SubscriptionPayment::query()->whereBetween('paid_on', [$today->startOfMonth(), $today->endOfMonth()])->sum('amount'),
            'suspended' => Masjid::query()->whereIn('status', [MasjidStatus::Suspended, MasjidStatus::Cancelled])->count(),
        ];

        $expiring = Masjid::query()->with('plan')
            ->where(fn ($q) => $q
                ->where(fn ($t) => $t->where('status', MasjidStatus::Trial)->whereBetween('trial_ends_at', [$today->subDays(30), $soon]))
                ->orWhere(fn ($a) => $a->where('status', MasjidStatus::Active)->whereBetween('paid_until', [$today->subDays(30), $soon])))
            ->get()->sortBy(fn (Masjid $m) => $m->endsOn())->take(10);

        return view('platform.dashboard', [
            'stats' => $stats,
            'expiring' => $expiring,
            'recent' => Masjid::query()->with('plan')->latest()->limit(8)->get(),
        ])->title(__('console.dashboard.title'));
    }
}
