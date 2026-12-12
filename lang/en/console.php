<?php

// The platform console is used only by the people who run the service: English only
// (exempt from lang:check, see TranslationChecker::ENGLISH_ONLY).

return [
    'no_end' => 'No end date',
    'subscription' => 'Subscription',
    'contact' => 'Contact',
    'email' => 'Email',
    'address' => 'Address',
    'trial_ends' => 'Trial ends',
    'paid_until' => 'Paid until',
    'days_left' => ':days days left',
    'days_over' => 'Ended :days days ago',
    'deletes_on' => 'Records will be deleted on :date unless renewed',
    'data_deleted' => 'Records deleted on :date',
    'terms_accepted' => 'Accepted the terms',
    'notes' => 'Internal notes',
    'notes_hint' => 'Only platform administrators see these.',
    'notes_saved' => 'Notes saved.',
    'reactivate' => 'Reactivate',
    'reactivate_confirm' => 'Let this masjid use the system again?',
    'reactivated' => 'Masjid reactivated.',

    'dashboard' => [
        'title' => 'Platform overview',
        'subtitle' => 'Every masjid using the service, and where each subscription stands.',
        'total' => 'Masjids',
        'paying' => 'Paying',
        'trial' => 'On free trial',
        'mrr' => 'Monthly recurring revenue',
        'mrr_hint' => 'Plan prices of paying masjids',
        'collected' => 'Collected this month',
        'suspended' => 'Suspended',
        'expiring' => 'Needs attention',
        'expiring_hint' => 'Trials and subscriptions ending within :days days, or recently ended.',
        'nothing_expiring' => 'Nothing is ending soon.',
        'recent' => 'Newest registrations',
    ],

    'masjids' => [
        'title' => 'Masjids',
        'subtitle' => 'Search, open a masjid, record a payment or extend a trial.',
        'search' => 'Search name, town, phone or email',
        'empty' => 'No masjids found.',
        'filters' => [
            'all' => 'All',
            'trial' => 'On trial',
            'active' => 'Paying',
            'expired' => 'Expired',
            'suspended' => 'Suspended',
        ],
        'columns' => [
            'masjid' => 'Masjid',
            'contact' => 'Contact person',
            'plan' => 'Plan',
            'status' => 'Status',
            'ends' => 'Ends on',
            'registered' => 'Registered',
        ],
    ],

    'usage' => [
        'users' => 'Users',
        'households' => 'Households',
        'residents' => 'People',
        'students' => 'Students',
        'teachers' => 'Teachers',
        'transactions' => 'Transactions',
    ],

    'users' => [
        'title' => 'Sign-in accounts',
        'empty' => 'No accounts.',
        'last_login' => 'last signed in :when',
        'never' => 'never signed in',
        'reset' => 'Reset password',
        'reset_confirm' => 'Give :user a new temporary password? They must change it when they next sign in.',
        'temp_title' => 'Temporary password for :user',
        'temp_text' => 'Share it with them privately. It is shown only once.',
    ],

    'payment' => [
        'record' => 'Record payment',
        'save' => 'Save payment',
        'saved' => 'Payment recorded. Paid until :date.',
        'history' => 'Payments',
        'empty' => 'No payments yet.',
        'period' => 'Covers',
        'by' => 'Recorded by',
        'months' => '{1} :count month|[2,*] :count months',
        'reference_hint' => 'UPI transaction id, cheque number or bank reference.',
        'extends_hint' => 'The paid period continues from the end of the current paid period or free trial, or starts today if the masjid has lapsed.',
        'methods' => [
            'upi' => 'UPI',
            'bank' => 'Bank transfer',
            'cash' => 'Cash',
            'online' => 'Online payment',
            'other' => 'Other',
        ],
        'fields' => [
            'months' => 'Months',
            'amount' => 'Amount',
            'method' => 'Method',
            'reference' => 'Reference',
            'paid_on' => 'Paid on',
            'notes' => 'Notes',
        ],
    ],

    'trial' => [
        'extend' => 'Extend trial',
        'days' => 'Extra days',
        'saved' => 'Trial extended.',
    ],

    'plan' => [
        'change' => 'Change plan',
        'saved' => 'Plan changed.',
    ],

    'suspend' => [
        'action' => 'Suspend',
        'text' => 'Its people will not be able to use the system until you reactivate it. Nothing is deleted.',
        'reason' => 'Reason',
        'saved' => 'Masjid suspended.',
    ],

    'plans' => [
        'title' => 'Plans',
        'subtitle' => 'What masjids pay each month. Plans marked "offered" appear on the registration page.',
        'create' => 'New plan',
        'edit' => 'Edit plan',
        'saved' => 'Plan saved.',
        'empty' => 'No plans yet.',
        'masjids' => 'Masjids',
        'offered' => 'Offered',
        'hidden' => 'Hidden',
        'offer_on_signup' => 'Offer this plan on the registration page',
        'fields' => [
            'name' => 'Name',
            'price_monthly' => 'Price per month (₹)',
            'description' => 'Short description',
            'sort_order' => 'Order',
            'is_active' => 'Offered',
        ],
    ],
];
