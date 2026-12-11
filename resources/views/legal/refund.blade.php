@php
    $sections = [
        'trial' => 'Free trial',
        'cancel' => 'Cancelling',
        'refunds' => 'Refunds',
        'mistakes' => 'Charged by mistake',
        'how' => 'How a refund is paid',
        'delivery' => 'Delivery of the service',
        'contact' => 'Contact',
    ];
@endphp
<x-legal.page :title="__('legal.refund.title')" :sections="$sections">
    <p>This policy covers the subscription to {{ $brand }}, software for mosques and madrasas provided by <strong>{{ $operator }}</strong>. It is part of our <a href="{{ route('legal.terms') }}">Terms of Service</a>.</p>

    <h2 id="trial">1. {{ $sections['trial'] }}</h2>
    <p>Every new masjid gets a free trial of <strong>{{ $trialDays }} days</strong> with no payment details. Nothing is charged when the trial ends. Use the trial to decide before you pay.</p>

    <h2 id="cancel">2. {{ $sections['cancel'] }}</h2>
    <ul>
        <li>You can cancel at any time by simply not renewing. There is no cancellation fee and no automatic renewal: we never charge you again unless you choose to pay.</li>
        <li>After you cancel you keep full access until the end of the period you have already paid for.</li>
        <li>When the period ends, your records are kept for {{ $retentionDays }} days so you can come back, and are then permanently deleted (see the <a href="{{ route('legal.terms') }}#ending">Terms of Service</a>).</li>
    </ul>

    <h2 id="refunds">3. {{ $sections['refunds'] }}</h2>
    <p>Subscription payments are <strong>not refundable</strong>, including when a masjid stops using the service partway through a paid period. This is because the service is available to you for the whole period you paid for, and the free trial lets you try everything first.</p>
    <p>The exception is if we close the service altogether: we will refund every whole month you have paid for but not used.</p>

    <h2 id="mistakes">4. {{ $sections['mistakes'] }}</h2>
    <p>If you were charged twice for the same period, or charged an amount different from what you chose, tell us within 30 days at <a href="mailto:{{ $email }}">{{ $email }}</a>. We will check it and refund the extra or wrong amount in full.</p>
    <p>If money left your account but your subscription was not extended, do not pay again. It is normally applied automatically within a few minutes. If it is not, write to us with the payment reference and we will fix it the same day or refund you.</p>

    <h2 id="how">5. {{ $sections['how'] }}</h2>
    <p>An approved refund is sent back to the same account or card you paid from, through Razorpay. It normally reaches you within <strong>5 to 7 working days</strong>, depending on your bank.</p>

    <h2 id="delivery">6. {{ $sections['delivery'] }}</h2>
    <p>{{ $brand }} is an online service. There is nothing to ship: your subscription is extended as soon as the payment is confirmed, and you can use it at once from any web browser.</p>

    <h2 id="contact">7. {{ $sections['contact'] }}</h2>
    @include('legal._contact')
</x-legal.page>
