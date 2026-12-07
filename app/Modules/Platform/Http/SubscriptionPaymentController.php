<?php

namespace App\Modules\Platform\Http;

use App\Modules\Platform\Models\SubscriptionOrder;
use App\Modules\Platform\Services\RazorpayGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

/** Pay the monthly subscription online: create an order, confirm the payment, and the webhook backup. */
class SubscriptionPaymentController
{
    /** Step 1: the masjid's administrator picks the months; we create the Razorpay order. */
    public function order(Request $request, RazorpayGateway $gateway): JsonResponse
    {
        abort_unless($request->user()->isAdmin() && $gateway->enabled(), 403);

        $data = $request->validate(['months' => ['required', 'integer', 'in:'.implode(',', config('platform.billing_months'))]]);
        $masjid = $request->user()->masjid()->withoutGlobalScopes()->firstOrFail();

        try {
            $order = $gateway->createOrder($masjid, (int) $data['months'], $request->user());
        } catch (Throwable $e) {
            Log::error('Razorpay order failed', ['masjid' => $masjid->id, 'error' => $e->getMessage()]);

            return response()->json(['message' => __('platform.subscription.pay.failed')], 502);
        }

        return response()->json([
            'key' => $gateway->keyId(),
            'order_id' => $order->razorpay_order_id,
            'amount' => $order->paise(),
            'currency' => 'INR',
            'name' => config('landing.name'),
            'description' => trans_choice('platform.subscription.pay.description', $order->months, ['count' => $order->months]),
            'prefill' => ['name' => $request->user()->name, 'email' => (string) $request->user()->email, 'contact' => ''],
        ]);
    }

    /** Step 2: Razorpay Checkout reports success; the signature is verified before anything is credited. */
    public function verify(Request $request, RazorpayGateway $gateway): JsonResponse
    {
        abort_unless($request->user()->isAdmin() && $gateway->enabled(), 403);

        $data = $request->validate([
            'razorpay_order_id' => ['required', 'string', 'max:60'],
            'razorpay_payment_id' => ['required', 'string', 'max:60'],
            'razorpay_signature' => ['required', 'string', 'max:200'],
        ]);

        $order = SubscriptionOrder::query()
            ->where('razorpay_order_id', $data['razorpay_order_id'])
            ->where('masjid_id', $request->user()->masjid_id)
            ->first();

        if ($order === null || ! $gateway->validPaymentSignature($data['razorpay_order_id'], $data['razorpay_payment_id'], $data['razorpay_signature'])) {
            return response()->json(['message' => __('platform.subscription.pay.invalid')], 422);
        }

        $gateway->fulfil($order, $data['razorpay_payment_id']);
        session()->flash('paid', true);

        return response()->json(['redirect' => route('subscription')]);
    }

    /** Backup path: Razorpay tells us about the payment even if the browser was closed. */
    public function webhook(Request $request, RazorpayGateway $gateway): JsonResponse
    {
        if (! $gateway->validWebhookSignature($request->getContent(), $request->header('X-Razorpay-Signature'))) {
            return response()->json(['message' => 'Invalid signature.'], 400);
        }

        $event = (string) $request->input('event');

        if (in_array($event, ['payment.captured', 'order.paid'], true)) {
            $payment = $request->input('payload.payment.entity', []);
            $orderId = $payment['order_id'] ?? $request->input('payload.order.entity.id');
            $order = $orderId ? SubscriptionOrder::query()->where('razorpay_order_id', $orderId)->first() : null;

            // Only credit what was actually paid for this order.
            if ($order !== null && isset($payment['id']) && (int) ($payment['amount'] ?? 0) === $order->paise()) {
                $gateway->fulfil($order, $payment['id']);
            }
        }

        return response()->json(['ok' => true]);
    }
}
