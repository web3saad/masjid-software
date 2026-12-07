<?php

namespace App\Modules\Platform\Models;

use App\Models\User;
use App\Modules\Platform\Enums\Access;
use App\Modules\Platform\Enums\MasjidStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A customer of the platform: one mosque with its own private data.
 * Not tenant-scoped itself — it is the tenant.
 */
#[Table('masjids')]
#[Fillable(['name', 'city', 'district', 'state', 'address', 'contact_name', 'contact_phone', 'contact_email',
    'plan_id', 'status', 'trial_ends_at', 'paid_until', 'suspended_reason', 'notes'])]
class Masjid extends Model
{
    protected function casts(): array
    {
        return [
            'status' => MasjidStatus::class,
            'trial_ends_at' => 'immutable_date',
            'paid_until' => 'immutable_date',
        ];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SubscriptionPayment::class)->latest('paid_on')->latest('id');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** Last day the masjid may use the system without paying again; null = no end (complimentary). */
    public function endsOn(): ?CarbonImmutable
    {
        return match ($this->status) {
            MasjidStatus::Trial => $this->trial_ends_at,
            default => $this->paid_until,
        };
    }

    public function access(?CarbonImmutable $today = null): Access
    {
        $today ??= CarbonImmutable::today();

        if (in_array($this->status, [MasjidStatus::Suspended, MasjidStatus::Cancelled], true)) {
            return Access::Blocked;
        }

        $end = $this->endsOn();

        if ($end === null || $today->lte($end)) {
            return Access::Ok;
        }

        if ($this->status === MasjidStatus::Active && $today->lte($end->addDays((int) config('platform.grace_days')))) {
            return Access::Grace;
        }

        return Access::Expired;
    }

    /** Days left before the trial or paid period ends (negative once past). Null = no end. */
    public function daysLeft(?CarbonImmutable $today = null): ?int
    {
        $end = $this->endsOn();

        return $end === null ? null : (int) ($today ?? CarbonImmutable::today())->diffInDays($end, false);
    }

    /** [badge tone, label] for lists: what the platform admin needs to act on. */
    public function badge(): array
    {
        return match ($this->access()) {
            Access::Blocked => ['danger', $this->status->label()],
            Access::Expired => ['danger', __('platform.status.expired')],
            Access::Grace => ['warning', __('platform.status.grace')],
            Access::Ok => $this->status === MasjidStatus::Trial ? ['info', $this->status->label()] : ['success', $this->status->label()],
        };
    }
}
