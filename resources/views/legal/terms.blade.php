@php
    $sections = [
        'about' => 'About these terms',
        'service' => 'The service',
        'account' => 'Your account',
        'trial' => 'Free trial',
        'price' => 'Price and payment',
        'refunds' => 'No refunds',
        'ending' => 'When your plan ends',
        'data' => 'Your data',
        'people' => 'Information about other people',
        'use' => 'Acceptable use',
        'suspension' => 'Suspension and closing',
        'availability' => 'Availability and backups',
        'liability' => 'Limits of our responsibility',
        'changes' => 'Changes to these terms',
        'law' => 'Law and disputes',
        'contact' => 'Contact',
    ];
@endphp
<x-legal.page :title="__('legal.terms.title')" :sections="$sections">
    <h2 id="about">1. {{ $sections['about'] }}</h2>
    <p>{{ $brand }} (“the service”) is software for mosques and madrasas, provided by <strong>{{ $operator }}</strong> (“we”, “us”). These terms are an agreement between us and the masjid, jamaat or committee that signs up (“you”, “the masjid”).</p>
    <p>By signing up, the person creating the account confirms that the masjid’s committee has authorised them to accept these terms on its behalf. Please also read our <a href="{{ route('legal.privacy') }}">Privacy Policy</a>, which explains how information is handled.</p>

    <h2 id="service">2. {{ $sections['service'] }}</h2>
    <p>The service lets a masjid keep its community records in one place: households and residents, accounts and receipts, monthly collections, marriage, birth and death records, welfare, events, and its madrasa (classes, students, teachers, attendance and examinations). It runs in a web browser. We host it, keep it updated and back it up.</p>
    <p>We keep improving the service, so screens and features may change. We will not remove a main feature that masjids rely on without telling you first.</p>

    <h2 id="account">3. {{ $sections['account'] }}</h2>
    <ul>
        <li>Give correct details when you sign up, and keep them up to date.</li>
        <li>Keep passwords private. Each person should have their own login.</li>
        <li>You decide who in your masjid gets an account and what they can see. You are responsible for what those users do in the service.</li>
        <li>Tell us straight away if you think someone has got into your account without permission.</li>
    </ul>

    <h2 id="trial">4. {{ $sections['trial'] }}</h2>
    <p>Every new masjid gets a free trial of <strong>{{ $trialDays }} days</strong>. No payment details are needed. The trial ends by itself; nothing is charged. To keep using the service after the trial, choose a paid plan.</p>

    <h2 id="price">5. {{ $sections['price'] }}</h2>
    <ul>
        @if ($price)
            <li>The current price is <strong>{{ $price }} per masjid per month</strong>.</li>
        @endif
        <li>You pay in advance, for {{ $billingMonths }} months at a time, online through Razorpay or by UPI or bank transfer that we confirm. Prices are in Indian rupees.</li>
        <li>We may change the price. We will tell you at least 30 days before, and a new price applies only from your next renewal — never to a period you have already paid for.</li>
    </ul>

    <h2 id="refunds">6. {{ $sections['refunds'] }}</h2>
    <p>Payments are <strong>not refunded</strong>, including when a masjid stops using the service partway through a paid period. You keep full access until the end of the period you paid for. The free trial is there so you can decide before you pay.</p>
    <p>If we charge you by mistake — for example twice for the same period — we will refund the extra payment.</p>
    <p>The same rules are set out on their own page: <a href="{{ route('legal.refund') }}">Cancellation &amp; Refund Policy</a>.</p>

    <h2 id="ending">7. {{ $sections['ending'] }}</h2>
    <ul>
        <li><strong>Grace period:</strong> when a paid period ends, you can keep working for {{ $graceDays }} more days while you renew.</li>
        <li><strong>Paused:</strong> after that (or when a free trial ends), the account is paused. You can still sign in to renew, but not use the rest of the service.</li>
        <li><strong>Kept for {{ $retentionDays }} days:</strong> your records are kept for {{ $retentionDays }} days after the day your plan or trial ended. If you renew within that time, everything continues exactly as before.</li>
        <li><strong>Then deleted:</strong> if you have not renewed after {{ $retentionDays }} days, we <strong>permanently delete</strong> all of the masjid’s records and uploaded files. Copies in our backups are removed within 14 days after that. Deleted records cannot be recovered.</li>
    </ul>
    <p>The date your records will be deleted is shown on your subscription page. Before it, download or print anything you want to keep from the reports pages.</p>
    <p>We keep your masjid’s name and contact details and the record of your payments after deletion, because the law requires us to keep billing records.</p>

    <h2 id="data">8. {{ $sections['data'] }}</h2>
    <p><strong>Your masjid owns the records it puts into the service.</strong> We use them only to provide the service to you. We do not sell them, use them for advertising, or show them to any other masjid. You can ask us to delete your account and records earlier than described above. Our <a href="{{ route('legal.privacy') }}">Privacy Policy</a> explains this in full.</p>

    <h2 id="people">9. {{ $sections['people'] }}</h2>
    <p>The service holds information about people in your community: residents and families, students (who are often children), donors, couples, and people asking for welfare help. For this information your masjid is responsible, under the Digital Personal Data Protection Act, 2023 and other laws, for:</p>
    <ul>
        <li>having a proper reason to keep each record, and telling people that you keep it;</li>
        <li>getting consent where it is needed — including consent from a parent or guardian for a child’s records;</li>
        <li>keeping the records accurate, and correcting or removing them when people ask and the law allows;</li>
        <li>giving access only to the people in your masjid who need it.</li>
    </ul>
    <p>We handle this information only on your behalf and on your instructions, as described in the Privacy Policy.</p>

    <h2 id="use">10. {{ $sections['use'] }}</h2>
    <p>You agree not to:</p>
    <ul>
        <li>use the service for anything unlawful, or to store content you have no right to keep;</li>
        <li>try to see another masjid’s records, get around security or permissions, or test the service for weaknesses without our written permission;</li>
        <li>upload harmful files, or overload the service on purpose;</li>
        <li>copy, resell or rent out the service or its software.</li>
    </ul>

    <h2 id="suspension">11. {{ $sections['suspension'] }}</h2>
    <p>You can stop at any time by not renewing. We may pause or close an account that does not pay or that seriously breaks these terms; where we can, we will warn you first and give you time to put things right.</p>
    <p>If we ever close the service altogether, we will give at least 60 days’ notice so you can download your records, and refund any whole months you have paid for but not used.</p>

    <h2 id="availability">12. {{ $sections['availability'] }}</h2>
    <p>We work to keep the service running at all times and back it up every day. Sometimes it may be unavailable for maintenance or because of problems outside our control, such as hosting or internet failures. We cannot promise that it will never be interrupted or that it will be free of errors.</p>

    <h2 id="liability">13. {{ $sections['liability'] }}</h2>
    <p>The service is a record-keeping tool. Decisions made using it — about money, marriages, welfare or students — remain the masjid’s own.</p>
    <p>As far as the law allows, we are not responsible for indirect losses (such as lost donations or lost time), and our total responsibility for any claim is limited to the amount you paid us in the three months before the claim arose. Nothing in these terms takes away rights you have under the law that cannot be taken away.</p>

    <h2 id="changes">14. {{ $sections['changes'] }}</h2>
    <p>We may update these terms. The date at the top shows the latest version. For important changes we will tell you in the service or by your contact details at least 15 days before they apply. If you keep using the service after that, the new terms apply.</p>

    <h2 id="law">15. {{ $sections['law'] }}</h2>
    <p>These terms are governed by the laws of India. If something goes wrong, please contact us first — most problems can be solved quickly. If a dispute cannot be settled, it will be decided by the courts {{ $jurisdiction ? 'at '.$jurisdiction : 'in India' }}.</p>

    <h2 id="contact">16. {{ $sections['contact'] }}</h2>
    <p>For questions about these terms, billing or your account:</p>
    @include('legal._contact')
</x-legal.page>
