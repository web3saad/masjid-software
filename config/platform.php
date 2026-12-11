<?php

/** The SaaS side: free trial, renewals and who can sign up. */
return [
    // Days of free use after a masjid registers.
    'trial_days' => (int) env('PLATFORM_TRIAL_DAYS', 14),

    // Days a masjid can keep working after its paid period ends, with a warning.
    'grace_days' => (int) env('PLATFORM_GRACE_DAYS', 5),

    // Show the renewal reminder this many days before the end.
    'remind_days' => 7,

    // Days a masjid's records are kept after its trial or paid period ends.
    // After that, app:purge-expired-masjids erases them (see /terms and /privacy).
    'data_retention_days' => 30,

    // Set to false to close self-registration.
    'registration_open' => (bool) env('PLATFORM_REGISTRATION_OPEN', true),

    // Months a masjid can pay for in one go.
    'billing_months' => [1, 3, 6, 12],

    // Razorpay: online payment of the monthly subscription. Leave the keys empty to
    // fall back to manual payments recorded by the platform administrator.
    'razorpay' => [
        'key_id' => env('RAZORPAY_KEY_ID'),
        'key_secret' => env('RAZORPAY_KEY_SECRET'),
        'webhook_secret' => env('RAZORPAY_WEBHOOK_SECRET'),
    ],
];
