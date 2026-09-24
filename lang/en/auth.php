<?php

// lang/en/auth.php

return [
    // Used by Laravel as well
    'failed' => 'Wrong phone number, email or password.',
    'password' => 'The password is not correct.',
    'throttle' => 'Too many tries. Please wait :seconds seconds and try again.',

    'deactivated' => 'Your account has been deactivated. Contact your school admin.',
    'school_suspended' => "Your school's account is suspended.",
    'not_set_up' => 'Your account is not set up yet. Contact your school admin.',
    'must_change_password' => 'Please choose a new password before you continue.',
    'signed_in' => 'Signed in.',
    'signed_out' => 'You have signed out.',
    'password_changed' => 'Your password has been changed.',

    'login' => [
        'title' => 'Sign in',
        'login' => 'Phone number or email',
        'login_help' => 'For example 0712345678.',
        'password' => 'Password',
        'remember' => 'Keep me signed in',
        'submit' => 'Sign in',
    ],

    'logout' => 'Sign out',

    'change_password' => [
        'title' => 'Change password',
        'current_password' => 'Current password',
        'password' => 'New password',
        'password_help' => 'At least 8 characters. Not your phone number.',
        'password_confirmation' => 'Type the new password again',
        'submit' => 'Save new password',
    ],
];
