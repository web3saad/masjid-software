<?php

return [
    'title' => 'Births and deaths',
    'subtitle' => 'The Jamaat’s birth and death registers.',
    'search_placeholder' => 'Registration no., name, household…',
    'view_resident' => 'Open resident',

    'fields' => [
        'registration_no' => 'Registration no.',
        'father' => 'Father',
        'mother' => 'Mother',
        'parents' => 'Parents',
        'place_of_birth' => 'Place of birth',
        'time_of_birth' => 'Time of birth',
        'date_of_death' => 'Date of death',
        'time_of_death' => 'Time of death',
        'place_of_death' => 'Place of death',
        'cause_of_death' => 'Cause of death',
        'burial_date' => 'Burial date',
        'burial_place' => 'Burial place',
        'grave_reference' => 'Grave reference',
        'informant_name' => 'Informant',
        'informant_relation' => 'Informant’s relation',
        'registered_on' => 'Registered on',
    ],

    'hints' => [
        'cause_of_death' => 'Optional and sensitive.',
    ],

    'births' => [
        'title' => 'Births',
        'create' => 'Register birth',
        'form_help' => 'The child is added to the person register as a member of the household.',
        'child' => 'Child',
        'child_name' => 'Child’s name',
        'family' => 'Family',
        'household_hint' => 'Filled in from a parent when empty.',
        'empty' => 'No births registered.',
        'registered' => 'Birth registered as :no.',
    ],

    'deaths' => [
        'title' => 'Deaths',
        'create' => 'Register death',
        'form_help' => 'The person is marked deceased in the person register.',
        'deceased' => 'Deceased',
        'empty' => 'No deaths registered.',
        'registered' => 'Death registered as :no.',
        'registered_head' => 'Death registered as :no. Please choose a new head for the household.',
        'is_head_warning' => 'This person is the household head. Choose a new head after registering.',
        'choose_new_head' => 'The household has no head now. Choose one on the household page:',
        'irreversible' => 'Check the details carefully. A registered death cannot be undone from the screen.',
        'history_reason' => 'Death register :no',
    ],

    'errors' => [
        'already_deceased' => 'This person is already registered as deceased.',
        'before_birth' => 'The date of death is before the date of birth.',
        'parent_younger' => 'A parent cannot be born after the child.',
    ],
];
