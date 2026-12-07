<?php

use App\Models\User;
use App\Modules\Platform\Enums\MasjidStatus;
use App\Modules\Platform\Models\Plan;
use App\Modules\Platform\Models\SubscriptionOrder;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config([
        'platform.razorpay.key_id' => 'rzp_test_key',
        'platform.razorpay.key_secret' => 'secret123',
        'platform.razorpay.webhook_secret' => 'hook456',
    ]);
    Plan::query()->update(['price_monthly' => 299]);

    $this->admin = User::factory()->admin()->create();
    $this->admin->masjid->forceFill(['status' => MasjidStatus::Trial, 'trial_ends_at' => now()->subDay()])->save();
    $this->masjid = $this->admin->masjid;
});

function startOrder($test, int $months = 3): array
{
    Http::fake(['api.razorpay.com/v1/orders' => Http::response(['id' => 'order_ABC123'])]);

    return $test->actingAs($test->admin)->postJson(route('subscription.order'), ['months' => $months])->assertOk()->json();
}

function checkoutSignature(string $order, string $payment): string
{
    return hash_hmac('sha256', $order.'|'.$payment, 'secret123');
}

it('shows the online payment box to the masjid administrator, even when expired', function () {
    $this->actingAs($this->admin)->get(route('subscription'))->assertOk()->assertSee('pay-btn')->assertSee('₹897');
});

it('hides the payment box when Razorpay is not configured', function () {
    config(['platform.razorpay.key_id' => null]);

    $this->actingAs($this->admin)->get(route('subscription'))->assertOk()->assertDontSee('pay-btn');
});

it('creates an order for the plan price, worked out on the server', function () {
    $json = startOrder($this, 3);

    expect($json['amount'])->toBe(89700)->and($json['order_id'])->toBe('order_ABC123')->and($json['key'])->toBe('rzp_test_key');
    Http::assertSent(fn ($r) => $r['amount'] === 89700 && $r['currency'] === 'INR');
    expect(SubscriptionOrder::query()->where('masjid_id', $this->masjid->id)->value('status'))->toBe('created');
});

it('rejects an unsupported number of months and non-administrators', function () {
    $this->actingAs($this->admin)->postJson(route('subscription.order'), ['months' => 2])->assertStatus(422);

    $teacher = User::factory()->teacher()->create();
    $this->actingAs($teacher)->postJson(route('subscription.order'), ['months' => 1])->assertForbidden();
});

it('extends the subscription once the checkout signature is verified', function () {
    startOrder($this, 3);

    $this->actingAs($this->admin)->postJson(route('subscription.verify'), [
        'razorpay_order_id' => 'order_ABC123', 'razorpay_payment_id' => 'pay_XYZ',
        'razorpay_signature' => checkoutSignature('order_ABC123', 'pay_XYZ'),
    ])->assertOk()->assertJson(['redirect' => route('subscription')]);

    $this->masjid->refresh();
    expect($this->masjid->status)->toBe(MasjidStatus::Active)
        ->and($this->masjid->access()->allowed())->toBeTrue()
        ->and($this->masjid->payments()->count())->toBe(1)
        ->and((float) $this->masjid->payments()->first()->amount)->toBe(897.0)
        ->and($this->masjid->payments()->first()->method)->toBe('online');

    // The page is open again for a masjid that was blocked.
    $this->actingAs($this->admin)->get(route('jamaat.dashboard'))->assertOk();
});

it('does not credit a payment with a wrong signature', function () {
    startOrder($this);

    $this->actingAs($this->admin)->postJson(route('subscription.verify'), [
        'razorpay_order_id' => 'order_ABC123', 'razorpay_payment_id' => 'pay_XYZ', 'razorpay_signature' => 'forged',
    ])->assertStatus(422);

    expect($this->masjid->payments()->count())->toBe(0)
        ->and($this->masjid->refresh()->status)->toBe(MasjidStatus::Trial);
});

it('credits a payment only once, whether the browser, the webhook or both report it', function () {
    startOrder($this, 1);
    $verify = fn () => $this->actingAs($this->admin)->postJson(route('subscription.verify'), [
        'razorpay_order_id' => 'order_ABC123', 'razorpay_payment_id' => 'pay_XYZ',
        'razorpay_signature' => checkoutSignature('order_ABC123', 'pay_XYZ'),
    ])->assertOk();
    $verify();
    $verify();

    $body = json_encode(['event' => 'payment.captured', 'payload' => ['payment' => ['entity' => ['id' => 'pay_XYZ', 'order_id' => 'order_ABC123', 'amount' => 29900]]]]);
    $this->call('POST', route('razorpay.webhook'), [], [], [], ['HTTP_X_RAZORPAY_SIGNATURE' => hash_hmac('sha256', $body, 'hook456'), 'CONTENT_TYPE' => 'application/json'], $body)->assertOk();

    expect($this->masjid->payments()->count())->toBe(1);
});

it('credits a payment from the webhook when the browser never came back', function () {
    startOrder($this, 1);
    auth()->logout();

    $body = json_encode(['event' => 'payment.captured', 'payload' => ['payment' => ['entity' => ['id' => 'pay_W1', 'order_id' => 'order_ABC123', 'amount' => 29900]]]]);
    $this->call('POST', route('razorpay.webhook'), [], [], [], ['HTTP_X_RAZORPAY_SIGNATURE' => hash_hmac('sha256', $body, 'hook456'), 'CONTENT_TYPE' => 'application/json'], $body)->assertOk();

    expect($this->masjid->refresh()->status)->toBe(MasjidStatus::Active)->and($this->masjid->payments()->count())->toBe(1);
});

it('ignores a webhook with a bad signature or the wrong amount', function () {
    startOrder($this, 1);
    $body = json_encode(['event' => 'payment.captured', 'payload' => ['payment' => ['entity' => ['id' => 'pay_W1', 'order_id' => 'order_ABC123', 'amount' => 29900]]]]);

    $this->call('POST', route('razorpay.webhook'), [], [], [], ['HTTP_X_RAZORPAY_SIGNATURE' => 'nope', 'CONTENT_TYPE' => 'application/json'], $body)->assertStatus(400);

    $cheap = json_encode(['event' => 'payment.captured', 'payload' => ['payment' => ['entity' => ['id' => 'pay_W2', 'order_id' => 'order_ABC123', 'amount' => 100]]]]);
    $this->call('POST', route('razorpay.webhook'), [], [], [], ['HTTP_X_RAZORPAY_SIGNATURE' => hash_hmac('sha256', $cheap, 'hook456'), 'CONTENT_TYPE' => 'application/json'], $cheap)->assertOk();

    expect($this->masjid->payments()->count())->toBe(0);
});
