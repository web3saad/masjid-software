<?php

// DRAFT translation (Kannada) — requires native-speaker review before go-live.
return [
    'role' => ['jamaat_admin' => 'ಜಮಾಅತ್ ನಿರ್ವಾಹಕ', 'teacher' => 'ಶಿಕ್ಷಕ'],
    'login_event' => [
        'login_success' => 'ಸೈನ್ ಇನ್ ಆಗಿದೆ',
        'login_failed' => 'ವಿಫಲ ಸೈನ್ ಇನ್',
        'lockout' => 'ತಡೆಹಿಡಿಯಲಾಗಿದೆ',
        'logout' => 'ಸೈನ್ ಔಟ್',
        'password_changed' => 'ಪಾಸ್‌ವರ್ಡ್ ಬದಲಿಸಲಾಗಿದೆ',
        'password_reset' => 'ಪಾಸ್‌ವರ್ಡ್ ಮರುಹೊಂದಿಸಲಾಗಿದೆ',
    ],

    'household_status' => ['active' => 'ಸಕ್ರಿಯ', 'inactive' => 'ನಿಷ್ಕ್ರಿಯ', 'archived' => 'ಆರ್ಕೈವ್'],
    'resident_status' => ['active' => 'ಸಕ್ರಿಯ', 'inactive' => 'ನಿಷ್ಕ್ರಿಯ', 'relocated' => 'ಸ್ಥಳಾಂತರಗೊಂಡ', 'deceased' => 'ಮರಣ ಹೊಂದಿದ'],
    'gender' => ['male' => 'ಪುರುಷ', 'female' => 'ಮಹಿಳೆ'],
    'residence' => ['india' => 'ಭಾರತದಲ್ಲಿ ವಾಸ', 'nri' => 'ಎನ್‌ಆರ್‌ಐ (ವಿದೇಶದಲ್ಲಿ ವಾಸ)'],
    'relation_to_head' => [
        'head' => 'ಕುಟುಂಬದ ಮುಖ್ಯಸ್ಥ', 'spouse' => 'ಸಂಗಾತಿ', 'son' => 'ಮಗ', 'daughter' => 'ಮಗಳು', 'father' => 'ತಂದೆ',
        'mother' => 'ತಾಯಿ', 'sibling' => 'ಸಹೋದರ/ಸಹೋದರಿ', 'grandchild' => 'ಮೊಮ್ಮಗು', 'in_law' => 'ಸಂಬಂಧಿ (ಅಳಿಯ/ಸೊಸೆ)', 'other' => 'ಇತರ',
    ],
    'marital_status' => ['single' => 'ಅವಿವಾಹಿತ', 'married' => 'ವಿವಾಹಿತ', 'divorced' => 'ವಿಚ್ಛೇದಿತ', 'widowed' => 'ವಿಧವೆ/ವಿಧುರ'],
    'resident_history_event' => [
        'registered' => 'ನೋಂದಾಯಿಸಲಾಗಿದೆ', 'transferred' => 'ವರ್ಗಾಯಿಸಲಾಗಿದೆ', 'status_changed' => 'ಸ್ಥಿತಿ ಬದಲಾಗಿದೆ',
        'linked_as_student' => 'ವಿದ್ಯಾರ್ಥಿಯಾಗಿ ದಾಖಲು', 'linked_as_teacher' => 'ಶಿಕ್ಷಕರಾಗಿ ಸಂಪರ್ಕ',
    ],

    'financial_year_status' => ['open' => 'ತೆರೆದಿದೆ', 'closed' => 'ಮುಚ್ಚಲಾಗಿದೆ'],
    'fund_type' => ['general' => 'ಸಾಮಾನ್ಯ', 'zakat' => 'ಝಕಾತ್', 'restricted' => 'ನಿರ್ಬಂಧಿತ'],
    'account_type' => ['cash' => 'ನಗದು', 'bank' => 'ಬ್ಯಾಂಕ್'],
    'transaction_type' => [
        'income' => 'ಆದಾಯ', 'expense' => 'ಖರ್ಚು', 'account_transfer' => 'ಖಾತೆ ವರ್ಗಾವಣೆ',
        'fund_transfer' => 'ನಿಧಿ ವರ್ಗಾವಣೆ', 'opening_balance' => 'ಆರಂಭಿಕ ಶಿಲ್ಕು', 'reversal' => 'ಹಿಮ್ಮುಖ ನಮೂದು',
    ],
    'transaction_status' => [
        'draft' => 'ಕರಡು', 'pending_approval' => 'ಅನುಮೋದನೆ ಬಾಕಿ', 'posted' => 'ದಾಖಲಾಗಿದೆ', 'rejected' => 'ತಿರಸ್ಕೃತ', 'reversed' => 'ಹಿಮ್ಮುಖಗೊಳಿಸಲಾಗಿದೆ',
    ],
    'payment_method' => ['cash' => 'ನಗದು', 'upi' => 'UPI', 'bank_transfer' => 'ಬ್ಯಾಂಕ್ ವರ್ಗಾವಣೆ', 'cheque' => 'ಚೆಕ್', 'card' => 'ಕಾರ್ಡ್', 'other' => 'ಇತರ'],
    'due_status' => ['due' => 'ಬಾಕಿ', 'partial' => 'ಭಾಗಶಃ ಪಾವತಿ', 'paid' => 'ಪಾವತಿಸಲಾಗಿದೆ', 'waived' => 'ಮನ್ನಾ'],

    'marriage_status' => [
        'draft' => 'ಕರಡು', 'submitted' => 'ಸಲ್ಲಿಸಲಾಗಿದೆ', 'under_verification' => 'ಪರಿಶೀಲನೆಯಲ್ಲಿ',
        'documents_required' => 'ದಾಖಲೆಗಳು ಅಗತ್ಯ', 'approved' => 'ಅನುಮೋದಿಸಲಾಗಿದೆ', 'completed' => 'ಪೂರ್ಣಗೊಂಡಿದೆ',
        'rejected' => 'ತಿರಸ್ಕೃತ', 'archived' => 'ಆರ್ಕೈವ್',
    ],
    'marriage_side' => ['groom' => 'ವರ', 'bride' => 'ವಧು', 'general' => 'ಸಾಮಾನ್ಯ'],
    'previous_marital_status' => ['never_married' => 'ಹಿಂದೆ ವಿವಾಹವಾಗಿಲ್ಲ', 'divorced' => 'ವಿಚ್ಛೇದಿತ', 'widowed' => 'ವಿಧವೆ/ವಿಧುರ'],
    'verification_status' => ['pending' => 'ಬಾಕಿ', 'verified' => 'ಪರಿಶೀಲಿಸಲಾಗಿದೆ', 'rejected' => 'ತಿರಸ್ಕೃತ'],

    'welfare_category' => [
        'medical' => 'ವೈದ್ಯಕೀಯ ನೆರವು', 'financial' => 'ಆರ್ಥಿಕ ನೆರವು', 'education' => 'ಶಿಕ್ಷಣ ನೆರವು',
        'emergency' => 'ತುರ್ತು ನೆರವು', 'other' => 'ಇತರ ನೆರವು',
    ],
    'welfare_status' => [
        'submitted' => 'ಸಲ್ಲಿಸಲಾಗಿದೆ', 'under_verification' => 'ಪರಿಶೀಲನೆಯಲ್ಲಿ', 'approved' => 'ಅನುಮೋದಿಸಲಾಗಿದೆ',
        'partially_paid' => 'ಭಾಗಶಃ ಪಾವತಿ', 'paid' => 'ಪಾವತಿಸಲಾಗಿದೆ', 'rejected' => 'ತಿರಸ್ಕೃತ', 'closed' => 'ಮುಚ್ಚಲಾಗಿದೆ',
    ],

    'event_category' => ['religious' => 'ಧಾರ್ಮಿಕ', 'community' => 'ಸಮುದಾಯ', 'madrasa' => 'ಮದ್ರಸ', 'meeting' => 'ಸಭೆ', 'other' => 'ಇತರ'],
    'event_status' => ['scheduled' => 'ನಿಗದಿಯಾಗಿದೆ', 'completed' => 'ಪೂರ್ಣಗೊಂಡಿದೆ', 'cancelled' => 'ರದ್ದಾಗಿದೆ'],
    'announcement_audience' => ['all' => 'ಎಲ್ಲರಿಗೂ', 'admins' => 'ನಿರ್ವಾಹಕರಿಗೆ', 'teachers' => 'ಶಿಕ್ಷಕರಿಗೆ'],

    'academic_year_status' => ['planning' => 'ಯೋಜನೆಯಲ್ಲಿ', 'active' => 'ಸಕ್ರಿಯ', 'closed' => 'ಮುಚ್ಚಲಾಗಿದೆ'],
    'teacher_status' => ['active' => 'ಸಕ್ರಿಯ', 'inactive' => 'ನಿಷ್ಕ್ರಿಯ'],
    'student_status' => ['active' => 'ಸಕ್ರಿಯ', 'graduated' => 'ಪದವೀಧರ', 'transferred' => 'ವರ್ಗಾವಣೆ', 'inactive' => 'ನಿಷ್ಕ್ರಿಯ'],
    'enrollment_status' => [
        'active' => 'ಸಕ್ರಿಯ', 'promoted' => 'ಬಡ್ತಿ', 'retained' => 'ಅದೇ ತರಗತಿಯಲ್ಲಿ', 'transferred_out' => 'ಹೊರಗೆ ವರ್ಗಾವಣೆ',
        'graduated' => 'ಪದವೀಧರ', 'withdrawn' => 'ಹಿಂತೆಗೆದುಕೊಳ್ಳಲಾಗಿದೆ',
    ],
    'attendance_status' => ['present' => 'ಹಾಜರು', 'absent' => 'ಗೈರು', 'leave' => 'ರಜೆ', 'late' => 'ತಡ'],
    'exam_type' => [
        'monthly_test' => 'ಮಾಸಿಕ ಪರೀಕ್ಷೆ', 'quarterly' => 'ತ್ರೈಮಾಸಿಕ ಪರೀಕ್ಷೆ', 'half_yearly' => 'ಅರ್ಧವಾರ್ಷಿಕ ಪರೀಕ್ಷೆ',
        'annual' => 'ವಾರ್ಷಿಕ ಪರೀಕ್ಷೆ', 'special' => 'ವಿಶೇಷ ಪರೀಕ್ಷೆ',
    ],
    'exam_status' => [
        'draft' => 'ಕರಡು', 'scheduled' => 'ನಿಗದಿಯಾಗಿದೆ', 'marks_entry' => 'ಅಂಕ ನಮೂದು', 'review' => 'ಪರಿಶೀಲನೆಯಲ್ಲಿ',
        'published' => 'ಪ್ರಕಟಿಸಲಾಗಿದೆ', 'archived' => 'ಆರ್ಕೈವ್',
    ],
    'mark_status' => ['draft' => 'ಕರಡು', 'submitted' => 'ಸಲ್ಲಿಸಲಾಗಿದೆ'],
    'result_status' => ['pass' => 'ಉತ್ತೀರ್ಣ', 'fail' => 'ಅನುತ್ತೀರ್ಣ', 'absent' => 'ಗೈರು', 'withheld' => 'ತಡೆಹಿಡಿಯಲಾಗಿದೆ'],
];
