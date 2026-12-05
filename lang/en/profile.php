<?php

return [
    'title' => 'My profile',
    'subtitle' => 'Your details, language, password and signed-in devices.',

    'sections' => [
        'details' => 'Details',
        'details_help' => 'Your name, email and preferred language.',
        'password' => 'Password',
        'password_help' => 'Changing your password signs you out on all other devices.',
        'sessions' => 'Signed-in devices',
        'sessions_help' => 'Devices where your account is currently signed in.',
    ],

    'username_hint' => 'Your username can only be changed by an administrator.',

    'fields' => [
        'current_password' => 'Current password',
        'confirm_with_password' => 'Confirm with your password',
    ],

    'actions' => [
        'change_password' => 'Change password',
        'logout_others' => 'Sign out other devices',
    ],

    'messages' => [
        'saved' => 'Your profile has been saved.',
        'password_changed' => 'Your password has been changed. Other devices were signed out.',
        'sessions_ended' => '{0} No other devices were signed in.|{1} Signed out :count device.|[2,*] Signed out :count devices.',
    ],

    'last_active' => 'active :time',
    'this_device' => 'This device',
];
