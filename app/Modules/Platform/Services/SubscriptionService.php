<?php

namespace App\Modules\Platform\Services;

use App\Core\Audit\AuditLogger;
use App\Modules\Platform\Enums\MasjidStatus;
use App\Modules\Platform\Models\Masjid;
use App\Modules\Platform\Models\Plan;
use App\Modules\Platform\Models\SubscriptionPayment;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** What the platform administrator does to a masjid's subscription. Every change is audit-logged. */
class SubscriptionService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * Records a payment and extends the paid period by whole months. The new period starts the
     * day after the current paid period or the running free trial ends, so paying early never
     * loses days. It starts today if the masjid has already lapsed.
     *
     * @param  array{amount: string|float, months: int, method: string, reference?: ?string, paid_on: string, notes?: ?string}  $data
     */
    public function recordPayment(Masjid $masjid, array $data): SubscriptionPayment
    {
        return DB::transaction(function () use ($masjid, $data): SubscriptionPayment {
            $masjid = Masjid::query()->lockForUpdate()->findOrFail($masjid->id);
            $today = CarbonImmutable::today();
            $current = match ($masjid->status) {
                MasjidStatus::Active => $masjid->paid_until,
                MasjidStatus::Trial => $masjid->trial_ends_at,
                default => null,
            };
            $start = $current?->gte($today) ? $current->addDay() : $today;
            $end = $start->addMonthsNoOverflow((int) $data['months'])->subDay();

            $payment = $masjid->payments()->create([
                'plan_id' => $masjid->plan_id,
                'amount' => $data['amount'],
                'months' => (int) $data['months'],
                'period_start' => $start,
                'period_end' => $end,
                'method' => $data['method'],
                'reference' => $data['reference'] ?? null,
                'paid_on' => $data['paid_on'],
                'notes' => $data['notes'] ?? null,
                'recorded_by' => Auth::id(),
            ]);

            $old = ['status' => $masjid->status->value, 'paid_until' => $masjid->paid_until?->toDateString()];
            $masjid->update(['status' => MasjidStatus::Active, 'paid_until' => $end, 'suspended_reason' => null]);
            $this->audit->record('subscription_paid', $masjid, $old,
                ['status' => 'active', 'paid_until' => $end->toDateString(), 'amount' => (string) $data['amount'], 'months' => (int) $data['months']]);

            return $payment;
        });
    }

    public function extendTrial(Masjid $masjid, int $days): void
    {
        $from = $masjid->trial_ends_at?->gte(CarbonImmutable::today()) ? $masjid->trial_ends_at : CarbonImmutable::today();
        $old = ['trial_ends_at' => $masjid->trial_ends_at?->toDateString()];
        $masjid->update(['status' => MasjidStatus::Trial, 'trial_ends_at' => $from->addDays($days)]);
        $this->audit->record('trial_extended', $masjid, $old, ['trial_ends_at' => $masjid->trial_ends_at->toDateString()]);
    }

    public function suspend(Masjid $masjid, string $reason): void
    {
        $old = ['status' => $masjid->status->value];
        $masjid->update(['status' => MasjidStatus::Suspended, 'suspended_reason' => $reason]);
        $this->audit->record('masjid_suspended', $masjid, $old, ['status' => 'suspended'], $reason);
    }

    /** Back to trial if it never paid, otherwise to active (the paid-until date still applies). */
    public function reactivate(Masjid $masjid): void
    {
        $status = $masjid->paid_until !== null || $masjid->payments()->exists() ? MasjidStatus::Active : MasjidStatus::Trial;
        $old = ['status' => $masjid->status->value];
        $masjid->update(['status' => $status, 'suspended_reason' => null]);
        $this->audit->record('masjid_reactivated', $masjid, $old, ['status' => $status->value]);
    }

    public function changePlan(Masjid $masjid, Plan $plan): void
    {
        $old = ['plan' => $masjid->plan?->name];
        $masjid->update(['plan_id' => $plan->id]);
        $this->audit->record('plan_changed', $masjid, $old, ['plan' => $plan->name]);
    }
}
