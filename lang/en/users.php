<?php

return [
    'title' => 'User Management',
    'subtitle' => 'Jamaat administrator and teacher accounts. There is no public registration.',
    'create_title' => 'Create user account',
    'edit_title' => 'Edit user account',
    'search_placeholder' => 'Search name, username or email',

    'fields' => [
        'name' => 'Full name',
        'username' => 'Username',
        'email' => 'Email',
        'role' => 'Role',
        'locale' => 'Preferred language',
        'last_login' => 'Last sign-in',
        'temporary_password' => 'Temporary password',
        'password' => 'Password',
        'password_confirmation' => 'Confirm password',
        'classes' => 'Classes',
        'password_status' => 'Password',
    ],

    'hints' => [
        'username' => 'Lower-case letters, numbers, dot, dash or underscore. Used to sign in.',
        'email' => 'Optional. Can also be used to sign in.',
        'teacher_role' => 'Teachers can only see their assigned Madrasa classes, students, attendance and marks. They can never see Jamaat finance, households, marriage or welfare records.',
        'admin_role' => 'Jamaat administrators have full access to Jamaat and Madrasa administration, user management and settings.',
        'temporary_password' => 'A temporary password is generated. The user must change it at first sign-in.',
        'password_share' => 'Share the username and password with the user. They sign in with it directly and can change it later from their profile.',
        'classes' => 'The teacher is assigned to these classes. They become class teacher where there is none yet, and take the subjects that have no teacher yet.',
        'no_classes' => 'No classes in the current academic year yet. Classes can be assigned later from the division page.',
    ],

    'filters' => [
        'all_roles' => 'All roles',
        'all_statuses' => 'All statuses',
    ],

    'actions' => [
        'create' => 'Create account',
        'view_account' => 'View account',
        'create_another' => 'Create another',
        'save_permissions' => 'Save permissions',
        'reset_password' => 'Reset password',
        'deactivate' => 'Deactivate account',
        'activate' => 'Activate account',
        'end_sessions' => 'Sign out everywhere',
    ],

    'created' => [
        'title' => 'Account created for :name',
        'text' => 'Give these sign-in details to the user. They must choose a new password when they first sign in.',
        'warning' => 'The temporary password is shown only once. Copy it now.',
    ],

    'messages' => [
        'created' => 'Account created for :name.',
        'updated' => 'Account for :name updated.',
        'permissions_saved' => 'Permissions saved.',
        'password_reset' => 'Password reset. The user has been signed out everywhere.',
        'deactivated' => 'Account deactivated. The user has been signed out.',
        'activated' => 'Account activated.',
    ],

    'errors' => [
        'permission_not_grantable' => 'The permission ":permission" cannot be given to this user.',
        'cannot_change_own_role' => 'You cannot change your own role.',
        'last_admin' => 'This is the last active Jamaat administrator. Create or activate another administrator first.',
        'cannot_deactivate_self' => 'You cannot deactivate your own account.',
        'reset_own_password' => 'Change your own password from your profile.',
        'end_own_sessions' => 'Use your profile to sign out your other devices.',
    ],

    'empty' => [
        'title' => 'No users found',
        'description' => 'Try a different search or clear the filters.',
        'login_history' => 'No sign-in activity yet',
        'sessions' => 'Not signed in on any device',
    ],

    'sections' => [
        'account' => 'Account',
        'permissions' => 'Permissions',
        'permissions_help' => 'What this user is allowed to do. The server enforces these on every request.',
        'login_history' => 'Sign-in history',
        'actions' => 'Account actions',
        'sessions' => 'Active sessions',
    ],

    'permissions' => [
        'from_role' => 'Included with the role',
        'extra' => 'Additional permissions',
        'extra_help' => 'Optional responsibilities for this teacher (for example, a head teacher). Only Madrasa permissions can be given to teachers.',
        'admin_has_all' => 'Jamaat administrators already have every administrative permission through their role.',
    ],

    'history' => [
        'event' => 'Event',
        'ip' => 'IP address',
    ],

    'reset' => [
        'confirm_title' => 'Reset password?',
        'confirm_text' => 'A new temporary password will be created for :name. They will be signed out on all devices and must choose a new password at next sign-in.',
        'done_title' => 'Password reset',
        'done_text' => 'Give this temporary password to the user. It is shown only once.',
    ],

    'deactivate' => [
        'confirm_title' => 'Deactivate account?',
        'confirm_text' => ':name will be signed out immediately and will not be able to sign in. Their records and history are kept.',
    ],

    'activate' => [
        'confirm_title' => 'Activate account?',
        'confirm_text' => ':name will be able to sign in again.',
    ],

    'sessions' => [
        'confirm_title' => 'Sign out everywhere?',
        'confirm_text' => ':name will be signed out on all devices.',
    ],

    'deactivated_on' => 'on :date by :by',
    'password_pending_change' => 'Temporary – must be changed at next sign-in',
    'password_changed_on' => 'Last changed :date',
    'self_actions_hint' => 'This is your own account. Manage your password and sessions from your profile.',
];
