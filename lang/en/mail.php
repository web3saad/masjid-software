<?php

return [
    'greeting' => 'Assalamu alaikum :name,',
    'salutation' => 'Regards, :name',

    'reset' => [
        'subject' => 'Reset your password',
        'intro' => 'We received a request to reset the password of your account. Press the button to choose a new one.',
        'action' => 'Choose a new password',
        'expires' => 'This link works for :minutes minutes and can be used once.',
        'ignore' => 'If you did not ask for this, you can ignore this email. Your password stays the same.',
    ],

    'reminder' => [
        'action' => 'Renew now',
        'help' => 'Questions? Write to :email or WhatsApp :phone.',
        'trial_ending' => [
            'subject' => 'Your free trial ends on :date',
            'intro' => 'The free trial of :masjid ends on :date.',
            'detail' => 'To carry on without a break, subscribe before then. The price is :price a month, and you can pay for 1, 3, 6 or 12 months at a time. Everything you have entered so far is kept.',
        ],
        'plan_ending' => [
            'subject' => 'Your subscription ends on :date',
            'intro' => 'The subscription of :masjid ends on :date.',
            'detail' => 'Please renew before then so your committee and teachers can keep working without interruption. You can keep working for :grace more days after that, but please do not wait.',
        ],
        'ended' => [
            'subject' => 'Your subscription has ended',
            'intro' => 'The plan of :masjid ended on :date.',
            'detail' => 'Please renew to continue. Your records are kept for :retention days after that date. If the plan is not renewed by :delete_date, they are permanently deleted.',
        ],
        'deletion' => [
            'subject' => 'Your masjid’s records will be deleted on :delete_date',
            'intro' => 'The plan of :masjid ended on :date and has not been renewed.',
            'detail' => 'On :delete_date all of its records and files will be permanently deleted, and they cannot be recovered. To keep them, renew before that day. If you want a copy, download or print your reports now.',
        ],
    ],
];
