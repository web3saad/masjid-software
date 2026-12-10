<?php

return [
    'role' => ['jamaat_admin' => 'Jamaat Admin', 'teacher' => 'Teacher'],
    'login_event' => [
        'login_success' => 'Signed in',
        'login_failed' => 'Failed sign-in',
        'lockout' => 'Locked out',
        'logout' => 'Signed out',
        'password_changed' => 'Password changed',
        'password_reset' => 'Password reset',
    ],

    'household_status' => ['active' => 'Active', 'inactive' => 'Inactive', 'archived' => 'Archived'],
    'resident_status' => ['active' => 'Active', 'inactive' => 'Inactive', 'relocated' => 'Relocated', 'deceased' => 'Deceased'],
    'gender' => ['male' => 'Male', 'female' => 'Female'],
    'residence' => ['india' => 'Lives in India', 'nri' => 'NRI (lives abroad)'],
    'relation_to_head' => [
        'head' => 'Head of family', 'spouse' => 'Spouse', 'son' => 'Son', 'daughter' => 'Daughter', 'father' => 'Father',
        'mother' => 'Mother', 'sibling' => 'Brother/Sister', 'grandchild' => 'Grandchild', 'in_law' => 'In-law', 'other' => 'Other',
    ],
    'marital_status' => ['single' => 'Single', 'married' => 'Married', 'divorced' => 'Divorced', 'widowed' => 'Widowed'],
    'resident_history_event' => [
        'registered' => 'Registered', 'transferred' => 'Transferred', 'status_changed' => 'Status changed',
        'linked_as_student' => 'Enrolled as student', 'linked_as_teacher' => 'Linked as teacher',
    ],

    'financial_year_status' => ['open' => 'Open', 'closed' => 'Closed'],
    'fund_type' => ['general' => 'General', 'zakat' => 'Zakat', 'restricted' => 'Restricted'],
    'account_type' => ['cash' => 'Cash', 'bank' => 'Bank'],
    'transaction_type' => [
        'income' => 'Income', 'expense' => 'Expense', 'account_transfer' => 'Account transfer',
        'fund_transfer' => 'Fund transfer', 'opening_balance' => 'Opening balance', 'reversal' => 'Reversal',
    ],
    'transaction_status' => [
        'draft' => 'Draft', 'pending_approval' => 'Pending approval', 'posted' => 'Posted', 'rejected' => 'Rejected', 'reversed' => 'Reversed',
    ],
    'payment_method' => ['cash' => 'Cash', 'upi' => 'UPI', 'bank_transfer' => 'Bank transfer', 'cheque' => 'Cheque', 'card' => 'Card', 'other' => 'Other'],
    'due_status' => ['due' => 'Due', 'partial' => 'Partly paid', 'paid' => 'Paid', 'waived' => 'Waived'],

    'marriage_status' => [
        'draft' => 'Draft', 'submitted' => 'Submitted', 'under_verification' => 'Under verification',
        'documents_required' => 'Documents required', 'approved' => 'Approved', 'completed' => 'Completed',
        'rejected' => 'Rejected', 'archived' => 'Archived',
    ],
    'marriage_side' => ['groom' => 'Groom', 'bride' => 'Bride', 'general' => 'General'],
    'previous_marital_status' => ['never_married' => 'Never married', 'divorced' => 'Divorced', 'widowed' => 'Widowed'],
    'verification_status' => ['pending' => 'Pending', 'verified' => 'Verified', 'rejected' => 'Rejected'],

    'welfare_category' => [
        'medical' => 'Medical assistance', 'financial' => 'Financial assistance', 'education' => 'Education assistance',
        'emergency' => 'Emergency assistance', 'other' => 'Other assistance',
    ],
    'welfare_status' => [
        'submitted' => 'Submitted', 'under_verification' => 'Under verification', 'approved' => 'Approved',
        'partially_paid' => 'Partly paid', 'paid' => 'Paid', 'rejected' => 'Rejected', 'closed' => 'Closed',
    ],

    'event_category' => ['religious' => 'Religious', 'community' => 'Community', 'madrasa' => 'Madrasa', 'meeting' => 'Meeting', 'other' => 'Other'],
    'event_status' => ['scheduled' => 'Scheduled', 'completed' => 'Completed', 'cancelled' => 'Cancelled'],
    'announcement_audience' => ['all' => 'Everyone', 'admins' => 'Administrators', 'teachers' => 'Teachers'],

    'academic_year_status' => ['planning' => 'Planning', 'active' => 'Active', 'closed' => 'Closed'],
    'teacher_status' => ['active' => 'Active', 'inactive' => 'Inactive'],
    'student_status' => ['active' => 'Active', 'graduated' => 'Graduated', 'transferred' => 'Transferred', 'inactive' => 'Inactive'],
    'enrollment_status' => [
        'active' => 'Active', 'promoted' => 'Promoted', 'retained' => 'Retained', 'transferred_out' => 'Transferred out',
        'graduated' => 'Graduated', 'withdrawn' => 'Withdrawn',
    ],
    'attendance_status' => ['present' => 'Present', 'absent' => 'Absent', 'leave' => 'Leave', 'late' => 'Late'],
    'exam_type' => [
        'monthly_test' => 'Monthly test', 'quarterly' => 'Quarterly examination', 'half_yearly' => 'Half-yearly examination',
        'annual' => 'Annual examination', 'special' => 'Special examination',
    ],
    'exam_status' => [
        'draft' => 'Draft', 'scheduled' => 'Scheduled', 'marks_entry' => 'Marks entry', 'review' => 'Under review',
        'published' => 'Published', 'archived' => 'Archived',
    ],
    'mark_status' => ['draft' => 'Draft', 'submitted' => 'Submitted'],
    'result_status' => ['pass' => 'Pass', 'fail' => 'Fail', 'absent' => 'Absent', 'withheld' => 'Withheld'],
];
