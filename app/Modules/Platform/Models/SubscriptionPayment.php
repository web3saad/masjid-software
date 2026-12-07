<?php

namespace App\Modules\Platform\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('subscription_payments')]
#[Fillable(['masjid_id', 'plan_id', 'amount', 'months', 'period_start', 'period_end', 'method', 'reference', 'paid_on', 'notes', 'recorded_by'])]
class SubscriptionPayment extends Model
{
    public const METHODS = ['upi', 'bank', 'cash', 'online', 'other'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'period_start' => 'date', 'period_end' => 'date', 'paid_on' => 'date'];
    }

    public function masjid(): BelongsTo
    {
        return $this->belongsTo(Masjid::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
