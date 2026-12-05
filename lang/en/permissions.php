<?php

// Labels for permission names (e.g. "accounts.approve" → permissions.accounts.approve).
return [
    'users' => ['manage' => 'Manage user accounts'],
    'settings' => ['manage' => 'Manage settings'],
    'audit' => ['view' => 'View audit log and sign-in history'],
    'jamaat' => [
        'dashboard' => 'Jamaat dashboard',
        'reports' => 'Jamaat reports and exports',
    ],
    'households' => [
        'view' => 'View households',
        'manage' => 'Register and edit households',
        'archive' => 'Archive households',
    ],
    'residents' => [
        'view' => 'View residents',
        'manage' => 'Register and edit residents',
        'transfer' => 'Transfer residents between households',
        'status' => 'Change resident status',
        'documents' => 'Manage resident documents',
    ],
    'accounts' => [
        'view' => 'View accounts and transactions',
        'record' => 'Record income and expenses',
        'approve' => 'Approve transactions',
        'reverse' => 'Reverse posted transactions',
        'transfer' => 'Account and fund transfers',
        'setup' => 'Set up accounts, funds and categories',
        'close_year' => 'Close a financial year',
    ],
    'marriage' => [
        'view' => 'View marriage applications',
        'manage' => 'Create and edit marriage applications',
        'verify' => 'Verify marriage documents',
        'approve' => 'Approve marriage applications',
    ],
    'welfare' => [
        'view' => 'View welfare requests',
        'manage' => 'Create and edit welfare requests',
        'approve' => 'Approve welfare requests',
        'confidential' => 'View confidential welfare cases',
    ],
    'registry' => [
        'view' => 'View birth and death records',
        'manage' => 'Register births and deaths',
    ],
    'events' => ['manage' => 'Manage events and announcements'],
    'madrasa' => [
        'dashboard' => 'Madrasa overview dashboard',
        'teach' => 'Teacher workspace',
        'reports' => 'Madrasa reports and report cards',
    ],
    'academics' => ['manage' => 'Manage academic years, classes and subjects'],
    'teachers' => ['manage' => 'Manage teachers'],
    'students' => [
        'view' => 'View all students',
        'manage' => 'Admit, edit and promote students',
    ],
    'attendance' => [
        'mark' => 'Mark attendance',
        'correct' => 'Correct attendance after the edit window',
    ],
    'exams' => ['manage' => 'Manage examinations'],
    'marks' => [
        'enter' => 'Enter marks',
        'unlock' => 'Reopen submitted marks',
    ],
    'results' => [
        'publish' => 'Compute and publish results',
        'principal_remarks' => 'Write principal remarks',
    ],
];
