<?php

return [
    'title' => 'Households',
    'subtitle' => 'Families registered with the Jamaat',
    'create_title' => 'Register household',
    'edit_title' => 'Edit household',
    'search_placeholder' => 'Search by code, head, house name, address or mobile',
    'no_head' => 'No head',
    'no_areas' => 'No areas exist yet. Add at least one area before registering households.',
    'no_head_warning' => 'This household has no head. Choose one of its members as the head of household.',
    'no_members' => 'No members registered yet.',
    'no_transactions' => 'No payments recorded for this household.',
    'outstanding' => 'Outstanding',
    'archive_help' => 'Archived households are kept for history but hidden from lists. A household can only be archived when no living members remain in it; transfer them first.',

    'fields' => [
        'code' => 'Code',
        'head' => 'Head of household',
        'head_name' => 'Name of head',
        'house_name' => 'House name',
        'house_number' => 'House number',
        'address_line' => 'Address',
        'area' => 'Area',
        'post_office' => 'Post office',
        'pin_code' => 'PIN code',
        'mobile' => 'Mobile',
        'members' => 'Members',
        'monthly_contribution' => 'Monthly contribution',
        'registration_date' => 'Registered on',
    ],

    'sections' => [
        'address' => 'House and address',
        'head' => 'Head of household',
        'members' => 'Members',
        'contributions' => 'Contributions and payments',
        'details' => 'Details',
        'change_head' => 'Change head of household',
        'status' => 'Status',
    ],

    'hints' => [
        'monthly_contribution' => 'Leave empty if this household has no fixed monthly contribution.',
        'with_head' => 'Register the head of household now',
    ],

    'filters' => [
        'all_areas' => 'All areas',
    ],

    'actions' => [
        'create' => 'Register household',
        'add_member' => 'Add member',
        'set_head' => 'Set as head',
        'archive' => 'Archive household',
        'mark_inactive' => 'Mark inactive',
        'mark_active' => 'Mark active',
        'record_payment' => 'Record payment',
    ],

    'messages' => [
        'created' => 'Household :code registered.',
        'updated' => 'Household updated.',
        'archived' => 'Household archived.',
        'head_changed' => 'Head of household changed.',
    ],

    'errors' => [
        'head_not_member' => 'The head must be a member of this household.',
        'has_members' => 'This household still has living members. Transfer them to another household first.',
        'use_archive' => 'Use “Archive household” to archive.',
    ],

    'empty' => [
        'title' => 'No households found',
        'description' => 'Register a household or change the filters.',
    ],
];
