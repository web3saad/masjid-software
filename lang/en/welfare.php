<?php

return [
    'title' => 'Welfare',
    'subtitle' => 'Help requests from households: verification, decision and payment.',
    'create_title' => 'New welfare request',
    'edit_title' => 'Edit welfare request',
    'empty' => 'No welfare requests.',
    'no_payments' => 'No payments yet.',
    'payments' => 'Payments',
    'remaining' => ':amount still to pay',
    'rejected_title' => 'This request was rejected',
    'confidential_notice' => 'Confidential request. Only people with the confidential-welfare permission can see it, and every view is logged.',
    'search_placeholder' => 'Request no., applicant, household…',
    'payment_description' => 'Welfare payment for :no',

    'fields' => [
        'request_no' => 'Request no.',
        'applicant' => 'Applicant',
        'requested_amount' => 'Requested',
        'approved_amount' => 'Approved',
        'paid_amount' => 'Paid',
        'description' => 'What help is needed and why',
        'verification_notes' => 'Verification notes',
        'is_confidential' => 'Confidential',
    ],

    'hints' => [
        'applicant' => 'The person asking for help. Their household is linked automatically.',
        'confidential' => 'Hide this request from anyone without the confidential-welfare permission. The beneficiary’s name is also left out of the accounts.',
        'approved_amount' => 'Up to the requested :amount.',
        'fund' => 'For example the Zakat fund, if this category may be paid from it.',
    ],

    'filters' => [
        'open' => 'Awaiting decision',
        'all_categories' => 'All categories',
    ],

    'actions' => [
        'create' => 'New request',
        'verify' => 'Start verification',
        'pay' => 'Record payment',
        'close' => 'Close',
    ],

    'dialogs' => [
        'verify' => 'Start verification',
        'approve' => 'Approve',
        'reject' => 'Reject',
        'pay' => 'Record payment',
        'close' => 'Close request',
    ],

    'messages' => [
        'created' => 'Request :no created.',
        'updated' => 'Request updated.',
        'verifying' => 'Verification started.',
        'approved' => 'Request approved.',
        'rejected' => 'Request rejected.',
        'paid' => 'Payment recorded in the accounts.',
        'closed' => 'Request closed.',
    ],

    'errors' => [
        'no_household' => 'The applicant must belong to a household.',
        'locked' => 'This request can no longer be edited.',
        'transition' => 'A request cannot move from :from to :to.',
        'more_than_requested' => 'The approved amount cannot be more than the requested amount.',
        'more_than_remaining' => 'Only :amount remains to be paid.',
        'not_payable' => 'Only approved requests can be paid.',
    ],
];
