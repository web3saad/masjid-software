<?php

return [
    'title' => 'Settings',
    'subtitle' => 'Organisation details and the rules the software follows.',
    'saved' => 'Settings saved.',
    'tabs' => [
        'organisation' => 'Organisation',
        'accounting' => 'Accounting',
        'madrasa' => 'Madrasa',
    ],
    'fields' => [
        'jamaat_name' => 'Jamaat name',
        'madrasa_name' => 'Madrasa name',
        'address' => 'Address',
        'fy_start_month' => 'Financial year starts in',
        'allow_self_approval' => 'Allow an admin to approve their own expenses',
        'attendance_edit_days' => 'Days teachers may edit past attendance',
        'sessions_per_day' => 'Attendance sessions per day',
        'low_attendance_threshold' => 'Low attendance below (%)',
    ],
    'hints' => [
        'organisation' => 'Names and address appear on receipts, certificates, report cards and printed reports.',
        'fy_start_month' => 'Applies to financial years opened from now on.',
        'allow_self_approval' => 'Leave off when more than one person handles the accounts.',
        'attendance_edit_days' => '0 = same day only. Older corrections need an administrator and a reason.',
    ],
];
