<?php

// DRAFT translation (Malayalam) — requires native-speaker review before go-live.
return [
    'role' => ['jamaat_admin' => 'ജമാഅത്ത് അഡ്മിൻ', 'teacher' => 'അധ്യാപകൻ'],
    'login_event' => [
        'login_success' => 'സൈൻ ഇൻ ചെയ്തു',
        'login_failed' => 'സൈൻ ഇൻ പരാജയപ്പെട്ടു',
        'lockout' => 'താൽക്കാലികമായി തടഞ്ഞു',
        'logout' => 'സൈൻ ഔട്ട്',
        'password_changed' => 'പാസ്‌വേഡ് മാറ്റി',
        'password_reset' => 'പാസ്‌വേഡ് റീസെറ്റ് ചെയ്തു',
    ],

    'household_status' => ['active' => 'സജീവം', 'inactive' => 'നിഷ്ക്രിയം', 'archived' => 'ആർക്കൈവ്'],
    'resident_status' => ['active' => 'സജീവം', 'inactive' => 'നിഷ്ക്രിയം', 'relocated' => 'താമസം മാറി', 'deceased' => 'മരണപ്പെട്ടു'],
    'gender' => ['male' => 'പുരുഷൻ', 'female' => 'സ്ത്രീ'],
    'residence' => ['india' => 'ഇന്ത്യയിൽ താമസം', 'nri' => 'എൻആർഐ (വിദേശത്ത് താമസം)'],
    'relation_to_head' => [
        'head' => 'കുടുംബനാഥൻ', 'spouse' => 'ജീവിതപങ്കാളി', 'son' => 'മകൻ', 'daughter' => 'മകൾ', 'father' => 'പിതാവ്',
        'mother' => 'മാതാവ്', 'sibling' => 'സഹോദരൻ/സഹോദരി', 'grandchild' => 'പേരക്കുട്ടി', 'in_law' => 'ബന്ധു (മരുമകൻ/മരുമകൾ)', 'other' => 'മറ്റുള്ളവ',
    ],
    'marital_status' => ['single' => 'അവിവാഹിതൻ', 'married' => 'വിവാഹിതൻ', 'divorced' => 'വിവാഹമോചിതൻ', 'widowed' => 'വിധവ/വിഭാര്യൻ'],
    'resident_history_event' => [
        'registered' => 'രജിസ്റ്റർ ചെയ്തു', 'transferred' => 'മാറ്റി', 'status_changed' => 'നില മാറി',
        'linked_as_student' => 'വിദ്യാർത്ഥിയായി ചേർത്തു', 'linked_as_teacher' => 'അധ്യാപകനായി ബന്ധിപ്പിച്ചു',
    ],

    'financial_year_status' => ['open' => 'തുറന്നത്', 'closed' => 'അവസാനിപ്പിച്ചത്'],
    'fund_type' => ['general' => 'പൊതു', 'zakat' => 'സകാത്ത്', 'restricted' => 'നിയന്ത്രിതം'],
    'account_type' => ['cash' => 'പണം', 'bank' => 'ബാങ്ക്'],
    'transaction_type' => [
        'income' => 'വരവ്', 'expense' => 'ചെലവ്', 'account_transfer' => 'അക്കൗണ്ട് കൈമാറ്റം',
        'fund_transfer' => 'ഫണ്ട് കൈമാറ്റം', 'opening_balance' => 'പ്രാരംഭ ബാക്കി', 'reversal' => 'റദ്ദാക്കൽ എൻട്രി',
    ],
    'transaction_status' => [
        'draft' => 'കരട്', 'pending_approval' => 'അംഗീകാരം കാത്തിരിക്കുന്നു', 'posted' => 'പോസ്റ്റ് ചെയ്തു', 'rejected' => 'നിരസിച്ചു', 'reversed' => 'റദ്ദാക്കി',
    ],
    'payment_method' => ['cash' => 'പണം', 'upi' => 'UPI', 'bank_transfer' => 'ബാങ്ക് ട്രാൻസ്ഫർ', 'cheque' => 'ചെക്ക്', 'card' => 'കാർഡ്', 'other' => 'മറ്റുള്ളവ'],
    'due_status' => ['due' => 'കുടിശ്ശിക', 'partial' => 'ഭാഗികമായി അടച്ചു', 'paid' => 'അടച്ചു', 'waived' => 'ഒഴിവാക്കി'],

    'marriage_status' => [
        'draft' => 'കരട്', 'submitted' => 'സമർപ്പിച്ചു', 'under_verification' => 'പരിശോധനയിൽ',
        'documents_required' => 'രേഖകൾ ആവശ്യമാണ്', 'approved' => 'അംഗീകരിച്ചു', 'completed' => 'പൂർത്തിയായി',
        'rejected' => 'നിരസിച്ചു', 'archived' => 'ആർക്കൈവ്',
    ],
    'marriage_side' => ['groom' => 'വരൻ', 'bride' => 'വധു', 'general' => 'പൊതു'],
    'previous_marital_status' => ['never_married' => 'മുമ്പ് വിവാഹം കഴിച്ചിട്ടില്ല', 'divorced' => 'വിവാഹമോചിതർ', 'widowed' => 'വിധവ/വിഭാര്യൻ'],
    'verification_status' => ['pending' => 'ബാക്കി', 'verified' => 'പരിശോധിച്ചു', 'rejected' => 'നിരസിച്ചു'],

    'welfare_category' => [
        'medical' => 'ചികിത്സാ സഹായം', 'financial' => 'സാമ്പത്തിക സഹായം', 'education' => 'വിദ്യാഭ്യാസ സഹായം',
        'emergency' => 'അടിയന്തര സഹായം', 'other' => 'മറ്റ് സഹായം',
    ],
    'welfare_status' => [
        'submitted' => 'സമർപ്പിച്ചു', 'under_verification' => 'പരിശോധനയിൽ', 'approved' => 'അംഗീകരിച്ചു',
        'partially_paid' => 'ഭാഗികമായി നൽകി', 'paid' => 'നൽകി', 'rejected' => 'നിരസിച്ചു', 'closed' => 'അവസാനിപ്പിച്ചു',
    ],

    'event_category' => ['religious' => 'മതപരം', 'community' => 'സാമൂഹികം', 'madrasa' => 'മദ്റസ', 'meeting' => 'യോഗം', 'other' => 'മറ്റുള്ളവ'],
    'event_status' => ['scheduled' => 'നിശ്ചയിച്ചു', 'completed' => 'പൂർത്തിയായി', 'cancelled' => 'റദ്ദാക്കി'],
    'announcement_audience' => ['all' => 'എല്ലാവർക്കും', 'admins' => 'അഡ്മിനിസ്ട്രേറ്റർമാർക്ക്', 'teachers' => 'അധ്യാപകർക്ക്'],

    'academic_year_status' => ['planning' => 'ആസൂത്രണത്തിൽ', 'active' => 'സജീവം', 'closed' => 'അവസാനിപ്പിച്ചത്'],
    'teacher_status' => ['active' => 'സജീവം', 'inactive' => 'നിഷ്ക്രിയം'],
    'student_status' => ['active' => 'സജീവം', 'graduated' => 'പഠനം പൂർത്തിയാക്കി', 'transferred' => 'മാറിപ്പോയി', 'inactive' => 'നിഷ്ക്രിയം'],
    'enrollment_status' => [
        'active' => 'സജീവം', 'promoted' => 'ക്ലാസ് കയറ്റം', 'retained' => 'അതേ ക്ലാസിൽ', 'transferred_out' => 'പുറത്തേക്ക് മാറി',
        'graduated' => 'പഠനം പൂർത്തിയാക്കി', 'withdrawn' => 'പിൻവലിച്ചു',
    ],
    'attendance_status' => ['present' => 'ഹാജർ', 'absent' => 'ഹാജരില്ല', 'leave' => 'അവധി', 'late' => 'വൈകി'],
    'exam_type' => [
        'monthly_test' => 'മാസ പരീക്ഷ', 'quarterly' => 'ത്രൈമാസ പരീക്ഷ', 'half_yearly' => 'അർദ്ധവാർഷിക പരീക്ഷ',
        'annual' => 'വാർഷിക പരീക്ഷ', 'special' => 'പ്രത്യേക പരീക്ഷ',
    ],
    'exam_status' => [
        'draft' => 'കരട്', 'scheduled' => 'നിശ്ചയിച്ചു', 'marks_entry' => 'മാർക്ക് രേഖപ്പെടുത്തൽ', 'review' => 'പരിശോധനയിൽ',
        'published' => 'പ്രസിദ്ധീകരിച്ചു', 'archived' => 'ആർക്കൈവ്',
    ],
    'mark_status' => ['draft' => 'കരട്', 'submitted' => 'സമർപ്പിച്ചു'],
    'result_status' => ['pass' => 'വിജയം', 'fail' => 'പരാജയം', 'absent' => 'ഹാജരില്ല', 'withheld' => 'തടഞ്ഞുവെച്ചു'],
];
