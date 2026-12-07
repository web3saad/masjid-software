<?php

namespace App\Modules\Platform\Services;

use App\Core\Tenancy\Tenancy;
use App\Models\User;
use App\Modules\Platform\Models\Masjid;
use App\Modules\Platform\Models\Plan;
use App\Modules\Platform\Models\SubscriptionOrder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Online payment of the monthly subscription through Razorpay (Orders API + Checkout).
 *
 * The amount is always worked out here from the masjid's plan, never taken from the browser.
 * A payment is applied once, whether it is confirmed by the browser, the webhook, or both.
 */
class RazorpayGateway
{
    private const API = 'https://api.razorpay.com/v1';

    public function __construct(
        private readonly SubscriptionService $subscriptions,
        private readonly Tenancy $tenancy,
    ) {}

    public function enabled(): bool
    {
        return filled(config('platform.razorpay.key_id')) && filled(config('platform.razorpay.key_secret'));
    }

    public function keyId(): string
    {
        return (string) config('platform.razorpay.key_id');
    }

    public function createOrder(Masjid $masjid, int $months, ?User $user = null): SubscriptionOrder
    {
        throw_unless($this->enabled(), RuntimeException::class, 'Razorpay is not configured.');
        throw_unless(in_array($months, config('platform.billing_months'), true), RuntimeException::class, 'Invalid number of months.');

        $plan = $masjid->plan ?? Plan::query()->active()->first();
        throw_if($plan === null, RuntimeException::class, 'No plan is available.');

        $amount = round((float) $plan->price_monthly * $months, 2);
        throw_if($amount <= 0, RuntimeException::class, 'The plan has no price.');

        $response = Http::withBasicAuth($this->keyId(), (string) config('platform.razorpay.key_secret'))
            ->acceptJson()->asJson()->timeout(15)
            ->post(self::API.'/orders', [
                'amount' => (int) round($amount * 100),
                'currency' => 'INR',
                'receipt' => 'masjid-'.$masjid->id.'-'.now()->format('YmdHis'),
                'notes' => ['masjid_id' => (string) $masjid->id, 'months' => (string) $months],
            ])->throw()->json();

        return SubscriptionOrder::query()->create([
            'masjid_id' => $masjid->id,
            'plan_id' => $plan->id,
            'user_id' => $user?->id,
            'razorpay_order_id' => $response['id'],
            'months' => $months,
            'amount' => $amount,
            'status' => 'created',
        ]);
    }

    /** The checkout confirmation: the signature proves Razorpay took payment for this exact order. */
    public function validPaymentSignature(string $orderId, string $paymentId, string $signature): bool
    {
        $expected = hash_hmac('sha256', $orderId.'|'.$paymentId, (string) config('platform.razorpay.key_secret'));

        return hash_equals($expected, $signature);
    }

    public function validWebhookSignature(string $body, ?string $signature): bool
    {
        $secret = (string) config('platform.razorpay.webhook_secret');

        return $secret !== '' && $signature !== null && hash_equals(hash_hmac('sha256', $body, $secret), $signature);
    }

    /** Extends the masjid's subscription for a paid order. Safe to call twice for the same payment. */
    public function fulfil(SubscriptionOrder $order, string $paymentId): SubscriptionOrder
    {
        return DB::transaction(function () use ($order, $paymentId): SubscriptionOrder {
            $order = SubscriptionOrder::query()->lockForUpdate()->findOrFail($order->id);

            if ($order->isPaid()) {
                return $order;
            }

            $masjid = Masjid::query()->findOrFail($order->masjid_id);

            $payment = $this->tenancy->run($masjid, fn () => $this->subscriptions->recordPayment($masjid, [
                'amount' => $order->amount,
                'months' => $order->months,
                'method' => 'online',
                'reference' => $paymentId,
                'paid_on' => now()->toDateString(),
                'notes' => 'Razorpay',
            ]));

            $order->update([
                'status' => 'paid',
                'razorpay_payment_id' => $paymentId,
                'subscription_payment_id' => $payment->id,
                'paid_at' => now(),
            ]);

            return $order;
        });
    }
}
