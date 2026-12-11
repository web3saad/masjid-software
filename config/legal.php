<?php

/** Who runs the service, as named in the Terms of Service and Privacy Policy (/terms, /privacy). */
return [
    // The person or business that sells the service and is responsible for it.
    'operator' => env('LEGAL_OPERATOR', 'Mahammad Sayad'),

    // Grievance officer under the IT Rules 2021 and the DPDP Act 2023.
    'grievance_officer' => env('LEGAL_GRIEVANCE_OFFICER', env('LEGAL_OPERATOR', 'Mahammad Sayad')),

    // Contact for legal, privacy and billing questions. Falls back to the landing page contacts.
    'email' => env('LEGAL_EMAIL', env('LANDING_EMAIL')),
    'whatsapp' => env('LEGAL_WHATSAPP', env('LANDING_WHATSAPP')),

    // Postal address shown on the Contact page, e.g. "12 Main Road, Mangaluru, Karnataka 575001". Blank = not shown.
    'address' => env('LEGAL_ADDRESS'),

    // City and state whose courts hear disputes, e.g. "Mangaluru, Karnataka". Blank = courts in India.
    'jurisdiction' => env('LEGAL_JURISDICTION'),

    // Shown as "Last updated" on both pages. Change it whenever the text changes.
    'updated' => '2026-12-11',
];
