<?php

return [
    // Laravel / Fortify
    'failed' => 'These credentials do not match our records.',
    'password' => 'The provided password is incorrect.',
    'throttle' => 'Too many login attempts. Please try again in :seconds seconds.',

    'deactivated' => 'Your account has been deactivated. Please contact the Jamaat administrator.',
    'no_role' => 'Your account has no role assigned. Please contact the Jamaat administrator.',

    'login' => [
        'title' => 'Sign in',
        'subtitle' => 'Jamaat & Madrasa administration',
        'login' => 'Username or email',
        'password' => 'Password',
        'submit' => 'Sign in',
        'signing_in' => 'Signing in…',
        'help' => 'Accounts are created by the Jamaat administrator. Forgot your password? Ask an administrator to reset it.',
    ],

    'confirm' => [
        'title' => 'Confirm your password',
        'text' => 'This is a sensitive action. Please enter your password to continue.',
        'submit' => 'Confirm',
    ],

    'password_change' => [
        'title' => 'Set a new password',
        'intro' => 'Welcome, :name. Please replace your temporary password before continuing.',
        'new_password' => 'New password',
        'confirm_password' => 'Confirm new password',
        'rules' => 'At least 10 characters, with letters and numbers.',
        'submit' => 'Save password',
        'success' => 'Your password has been changed.',
    ],
];
