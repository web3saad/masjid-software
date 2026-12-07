<?php

/** Public marketing page shown to signed-out visitors at "/". */
return [
    // Product name shown in the header and footer.
    'name' => env('LANDING_NAME', 'Masjid Manager'),

    // How interested mosques reach you. Leave blank to hide the button.
    'email' => env('LANDING_EMAIL'),
    'whatsapp' => env('LANDING_WHATSAPP'), // digits only with country code, e.g. 919876543210
];
