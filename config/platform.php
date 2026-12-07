<?php

/** The SaaS side: free trial, renewals and who can sign up. */
return [
    // Days of free use after a masjid registers.
    'trial_days' => (int) env('PLATFORM_TRIAL_DAYS', 14),

    // Days a masjid can keep working after its paid period ends, with a warning.
    'grace_days' => (int) env('PLATFORM_GRACE_DAYS', 5),

    // Show the renewal reminder this many days before the end.
    'remind_days' => 7,

    // Set to false to close self-registration.
    'registration_open' => (bool) env('PLATFORM_REGISTRATION_OPEN', true),
];
