<?php

namespace App\Modules\Platform\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A Razorpay order for a masjid's subscription; "paid" once the payment is verified. */
#[Table('subscription_orders')]
#[Fillable(['masjid_id', 'plan_id', 'user_id', 'razorpay_order_id', 'razorpay_payment_id', 'months', 'amount', 'status', 'subscription_payment_id', 'paid_at'])]
class SubscriptionOrder extends Model
{
    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'paid_at' => 'datetime'];
    }

    public function masjid(): BelongsTo
    {
        return $this->belongsTo(Masjid::class);
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    /** Amount in paise, as Razorpay expects. */
    public function paise(): int
    {
        return (int) round(((float) $this->amount) * 100);
    }
}
