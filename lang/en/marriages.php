<?php

return [
    'title' => 'Marriages',
    'subtitle' => 'Nikah applications, verification and the Jamaat marriage register.',
    'create_title' => 'New marriage application',
    'edit_title' => 'Edit marriage application',
    'form_help' => 'Pick a registered resident to fill in their details, or type them for someone from another Jamaat.',
    'groom' => 'Groom',
    'bride' => 'Bride',
    'created' => 'Application created',
    'empty' => 'No marriage applications yet.',
    'no_witnesses' => 'No witnesses recorded.',
    'rejected_title' => 'This application was rejected',
    'search_placeholder' => 'Application no., record no., name, mobile…',
    'disclaimer' => 'This is a community record issued by the Jamaat. It is not a government marriage registration certificate.',

    'sections' => [
        'nikah' => 'Nikah details',
        'witnesses' => 'Witnesses',
        'documents' => 'Documents',
    ],

    'fields' => [
        'application_no' => 'Application no.',
        'record_no' => 'Record no.',
        'linked_resident' => 'Registered resident',
        'full_name' => 'Full name',
        'date_of_birth' => 'Date of birth',
        'father_name' => 'Father’s name',
        'mother_name' => 'Mother’s name',
        'address' => 'Address',
        'mobile' => 'Mobile',
        'occupation' => 'Occupation',
        'education' => 'Education',
        'mahallu_name' => 'Home Mahallu / Jamaat',
        'previous_marital_status' => 'Previous marital status',
        'guardian_name' => 'Guardian (Wali)',
        'guardian_relation' => 'Guardian’s relation',
        'guardian_mobile' => 'Guardian’s mobile',
        'nikah_date' => 'Nikah date',
        'nikah_time' => 'Nikah time',
        'venue' => 'Venue',
        'venue_mahallu' => 'Held under Mahallu',
        'mahr' => 'Mahr',
        'mahr_description' => 'Mahr (description)',
        'mahr_amount' => 'Mahr amount',
        'officiant_name' => 'Khazi / officiant',
        'internal_notes' => 'Internal notes',
    ],

    'hints' => [
        'linked_resident' => 'Optional. Search the person register to fill in the details below.',
        'mahallu_name' => 'Only if the person belongs to another Jamaat.',
        'venue_mahallu' => 'Only if the Nikah is held under another Jamaat.',
        'wali' => 'Required for the bride.',
        'internal_notes' => 'Never printed.',
    ],

    'filters' => [
        'open' => 'Awaiting decision',
        'year' => 'Year',
    ],

    'stats' => [
        'open' => 'Awaiting decision',
        'approved' => 'Approved, Nikah pending',
        'completed_year' => 'Marriages this year',
    ],

    'actions' => [
        'create' => 'New application',
        'add_witness' => 'Add witness',
        'print_application' => 'Print application',
        'print_record' => 'Print Jamaat record',
    ],

    'transitions' => [
        'submitted' => 'Submit',
        'under_verification' => 'Start verification',
        'documents_required' => 'Ask for documents',
        'approved' => 'Approve',
        'rejected' => 'Reject',
        'completed' => 'Mark Nikah completed',
        'archived' => 'Archive',
    ],

    'documents' => [
        'file' => 'File',
        'type' => 'Document',
        'side' => 'For',
        'verify' => 'Verify',
        'reject_title' => 'Reject document',
        'empty' => 'No documents uploaded.',
        'types' => [
            'id_proof' => 'ID proof',
            'age_proof' => 'Age proof',
            'photo' => 'Photograph',
            'noc' => 'NOC from home Jamaat',
            'divorce_or_death_certificate' => 'Divorce / death certificate',
            'other' => 'Other',
        ],
    ],

    'messages' => [
        'created' => 'Application :no created.',
        'updated' => 'Application updated.',
        'moved' => 'Status changed to :status.',
        'document_added' => 'Document uploaded.',
    ],

    'errors' => [
        'locked' => 'This application can no longer be changed.',
        'transition' => 'An application cannot move from :from to :to.',
        'reason_required' => 'Please give a reason.',
        'documents_unverified' => 'Every document must be verified before approval.',
        'under_age' => 'The :side is below the legal minimum age of :age on the Nikah date.',
        'nikah_not_held' => 'Set a Nikah date that is today or earlier before marking it completed.',
    ],

    'print' => [
        'application' => 'Marriage application',
        'record' => 'Jamaat Marriage Record',
        'record_text' => 'This is to record that the Nikah of :groom and :bride was solemnised on :date at :venue, with the details below.',
        'groom_signature' => 'Groom’s signature',
        'guardian_signature' => 'Bride’s guardian (Wali)',
        'khazi_signature' => 'Khazi / officiant',
    ],
];
