@php
    $sections = [
        'who' => 'Who we are and what this covers',
        'collect' => 'What information is kept',
        'use' => 'How we use it',
        'cookies' => 'Cookies',
        'share' => 'Who we share it with',
        'protect' => 'How we protect it',
        'keep' => 'How long we keep it',
        'rights' => 'Your rights',
        'children' => 'Children',
        'grievance' => 'Grievance officer',
        'changes' => 'Changes to this policy',
    ];
@endphp
<x-legal.page :title="__('legal.privacy.title')" :sections="$sections">
    <h2 id="who">1. {{ $sections['who'] }}</h2>
    <p>{{ $brand }} is software for mosques and madrasas, provided by <strong>{{ $operator }}</strong> (“we”, “us”). This policy explains what information the service holds, why, and what happens to it. It is written with India’s Digital Personal Data Protection Act, 2023 (“DPDP Act”) in mind.</p>
    <p>The service holds two kinds of information, and responsibility differs for each:</p>
    <ul>
        <li><strong>Account information</strong> — about the masjid as our customer and the people who sign in (its administrators and teachers). We decide how this is used, and we are responsible for it.</li>
        <li><strong>Community records</strong> — what a masjid keeps about its own community: residents, families, students, donations, marriages, welfare and so on. <strong>The masjid decides</strong> what to keep and why, and is responsible for it. We only store and process these records for the masjid, on its instructions.</li>
    </ul>
    <p>If you are a member of a masjid’s community and have a question about your records, please contact your masjid first. We will help the masjid answer you.</p>

    <h2 id="collect">2. {{ $sections['collect'] }}</h2>
    <p><strong>Account information</strong></p>
    <ul>
        <li>The masjid’s name, city and address; the contact person’s name, phone number and email.</li>
        <li>For each user: name, username, email (optional), preferred language and password. Passwords are stored only in scrambled (hashed) form — nobody, including us, can read them.</li>
        <li>Sign-in history (time, IP address, browser and device) and a log of changes made in the service, kept for security.</li>
        <li>Payments: amount, months paid for, and Razorpay order and payment numbers. Card, UPI and bank details are entered on Razorpay’s own page — we never see or store them.</li>
    </ul>
    <p><strong>Community records</strong> — whatever the masjid enters, which may include:</p>
    <ul>
        <li>names, family relationships, addresses, phone numbers, dates of birth, photos and documents;</li>
        <li>donations, dues and other payments;</li>
        <li>marriage, birth and death records;</li>
        <li>welfare requests, which can describe a family’s money or health difficulties;</li>
        <li>madrasa records for students and teachers: classes, attendance, marks and report cards.</li>
    </ul>

    <h2 id="use">3. {{ $sections['use'] }}</h2>
    <ul>
        <li>to run the service for the masjid and show each user what their role allows;</li>
        <li>to keep accounts secure — sign-in checks, stopping repeated wrong passwords, investigating misuse;</li>
        <li>to send you e-mail: password-reset links, and reminders before a trial or plan ends, after it has ended, and before records are deleted;</li>
        <li>for billing and receipts;</li>
        <li>to answer support requests, when the masjid asks us to look into a problem;</li>
        <li>where the law requires it.</li>
    </ul>
    <p>We do <strong>not</strong> sell information, show advertising, or use community records for any purpose of our own.</p>

    <h2 id="cookies">4. {{ $sections['cookies'] }}</h2>
    <p>We use only the cookies the service needs to work: one that keeps you signed in, one that protects forms against forgery, and one that remembers your language. There are no advertising or analytics cookies and no third-party trackers. The payment page loads Razorpay’s checkout, which is covered by Razorpay’s own privacy policy.</p>

    <h2 id="share">5. {{ $sections['share'] }}</h2>
    <ul>
        <li><strong>Our hosting provider</strong>, whose servers the service runs on. It stores the data but does not use it.</li>
        <li><strong>Brevo</strong>, our e-mail delivery service, which sends the messages described above (it sees the recipient’s name and address and the message).</li>
        <li><strong>Razorpay</strong>, to process subscription payments.</li>
        <li><strong>Authorities</strong>, only when Indian law requires us to, such as under a valid court order.</li>
    </ul>
    <p>We never share one masjid’s records with another masjid. Each masjid’s records are kept separate, and every request is checked so that users see only their own masjid’s records.</p>

    <h2 id="protect">6. {{ $sections['protect'] }}</h2>
    <ul>
        <li>All traffic is encrypted (HTTPS).</li>
        <li>Passwords are hashed; repeated wrong sign-in attempts are blocked for a while.</li>
        <li>Access is by role: for example, teachers see only their own classes, never accounts or community records.</li>
        <li>Sensitive actions ask for the password again, and changes are recorded in an audit log.</li>
        <li>The data is backed up every day. Backups are kept for 14 days, with access limited to us.</li>
    </ul>
    <p>No system is perfectly secure. If a breach affects personal information, we will inform the affected masjids and the Data Protection Board of India as the law requires.</p>

    <h2 id="keep">7. {{ $sections['keep'] }}</h2>
    <ul>
        <li>While the masjid’s plan or trial is active, we keep its information so the service works.</li>
        <li>When the plan or trial ends and is not renewed, all the masjid’s records and files are kept for <strong>{{ $retentionDays }} days</strong>, then <strong>permanently deleted</strong>. Backup copies are removed within 14 days after that. See section 7 of the <a href="{{ route('legal.terms') }}#ending">Terms of Service</a>.</li>
        <li>A masjid can ask us to delete its records sooner.</li>
        <li>We keep the masjid’s name, contact details and payment records for as long as tax and accounting law requires, even after the rest is deleted.</li>
    </ul>

    <h2 id="rights">8. {{ $sections['rights'] }}</h2>
    <p>Under the DPDP Act you have the right to see a summary of the personal information held about you, to have it corrected or completed, to have it erased when it is no longer needed, to nominate someone to act for you, and to complain.</p>
    <ul>
        <li><strong>Masjid administrators</strong> can view, correct, download and remove most records themselves in the service, or ask us.</li>
        <li><strong>Members of a masjid’s community</strong> should ask their masjid, which controls their records. If the masjid does not respond, you can contact our grievance officer below.</li>
    </ul>

    <h2 id="children">9. {{ $sections['children'] }}</h2>
    <p>Madrasa records are about children. The masjid must obtain verifiable consent from a parent or guardian before keeping a child’s records, as the DPDP Act requires. We use children’s information only to provide the service to the masjid, and never for tracking, profiling or advertising.</p>

    <h2 id="grievance">10. {{ $sections['grievance'] }}</h2>
    <p>For any concern or complaint about privacy or personal information, contact our grievance officer, <strong>{{ $officer }}</strong>:</p>
    @include('legal._contact')
    <p>We acknowledge complaints within 24 hours and aim to resolve them within 15 days. If you are not satisfied with our answer, you may complain to the Data Protection Board of India.</p>

    <h2 id="changes">11. {{ $sections['changes'] }}</h2>
    <p>We may update this policy. The date at the top shows the latest version. For important changes we will tell masjids in the service or by their contact details before they apply.</p>
</x-legal.page>
