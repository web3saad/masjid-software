<?php

return [
    'title' => 'Residents',
    'subtitle' => 'Every person known to the Jamaat',
    'create_title' => 'Register resident',
    'edit_title' => 'Edit resident',
    'search_placeholder' => 'Search by name, code, mobile or father’s name',
    'non_member' => 'Non-member',
    'age_years' => ':age yrs',
    'approx' => 'approx.',
    'child_of' => 'c/o :name',
    'no_history' => 'No history recorded.',

    'fields' => [
        'code' => 'Code',
        'household' => 'Household',
        'relation_to_head' => 'Relation to head',
        'is_member' => 'Jamaat member',
        'full_name' => 'Full name',
        'full_name_local' => 'Name in Kannada / Malayalam',
        'gender' => 'Gender',
        'date_of_birth' => 'Date of birth',
        'dob_is_approximate' => 'Date of birth is approximate',
        'age' => 'Age',
        'father_name' => 'Father’s name',
        'mother_name' => 'Mother’s name',
        'spouse_name' => 'Spouse’s name',
        'marital_status' => 'Marital status',
        'mobile' => 'Mobile',
        'alt_mobile' => 'Alternate mobile',
        'email' => 'Email',
        'address' => 'Address',
        'occupation' => 'Profession',
        'residence' => 'Residence',
        'education' => 'Education',
        'registration_date' => 'Registered on',
        'photo' => 'Photo',
    ],

    'sections' => [
        'household' => 'Household',
        'personal' => 'Personal details',
        'contact' => 'Contact and other details',
        'history' => 'History',
        'documents' => 'Documents',
        'linked_records' => 'Linked records',
    ],

    'hints' => [
        'is_member' => 'Member of a Jamaat household',
        'is_member_help' => 'Untick for people who are not Jamaat members (for example a teacher or student from outside).',
        'find_household' => 'Type a household code, head’s name or mobile',
        'household_change' => 'Use “Transfer” on the profile to move this person to another household.',
        'full_name_local' => 'Shown when the interface is in Kannada or Malayalam.',
        'address' => 'Only needed when different from the household address.',
        'photo' => 'JPG, PNG or WebP, up to 5 MB.',
        'deceased' => 'Deaths are recorded through the Birth & Death register, which also updates the status.',
    ],

    'filters' => [
        'all_genders' => 'All genders',
        'members_and_others' => 'Members and non-members',
        'type_all' => 'Everyone',
        'type_members' => 'Members',
        'type_others' => 'Non-members',
        'members_only' => 'Members only',
        'non_members' => 'Non-members only',
        'age_min' => 'Age from',
        'age_max' => 'to',
    ],

    'actions' => [
        'create' => 'Register resident',
        'transfer' => 'Transfer',
        'change_status' => 'Change status',
    ],

    'transfer' => [
        'to_household' => 'Move to household',
        'effective_date' => 'Effective date',
        'head_warning' => 'This person is the head of their current household. That household will need a new head after the transfer.',
    ],

    'duplicates' => [
        'title' => 'Possible duplicate',
        'text' => 'People with a similar name are already registered. Check them before continuing.',
        'confirm' => 'I have checked: this is a different person',
    ],

    'documents' => [
        'type' => 'Document type',
        'file' => 'File',
        'upload' => 'Upload',
        'empty' => 'No documents uploaded.',
        'delete_title' => 'Delete this document?',
        'delete_text' => 'The document will be removed from this profile.',
        'types' => [
            'id_proof' => 'ID proof',
            'address_proof' => 'Address proof',
            'birth_certificate' => 'Birth certificate',
            'photo_id' => 'Photo ID',
            'other' => 'Other',
            'photo' => 'Photo',
        ],
    ],

    'linked' => [
        'student' => 'Madrasa student :code',
        'teacher' => 'Madrasa teacher :code',
        'birth' => 'Birth record :no',
        'death' => 'Death record :no',
    ],

    'messages' => [
        'created' => 'Resident :code registered.',
        'updated' => 'Resident updated.',
        'transferred' => 'Resident transferred.',
        'status_changed' => 'Status changed.',
        'document_uploaded' => 'Document uploaded.',
        'document_deleted' => 'Document deleted.',
    ],

    'errors' => [
        'same_household' => 'This person is already in that household.',
        'deceased' => 'This person is recorded as deceased.',
        'use_death_register' => 'Record a death through the Birth & Death register.',
    ],

    'empty' => [
        'title' => 'No residents found',
        'description' => 'Register a resident or change the filters.',
    ],
];
