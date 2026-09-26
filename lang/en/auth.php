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
        'title' => 'Welcome back',
        'intro' => 'Sign in to see your day.',
        'login' => 'Phone number or email',
        'login_help' => 'For example 0712345678.',
        'password' => 'Password',
        'remember' => 'Keep me signed in',
        'submit' => 'Sign in',
    ],

    'logout' => 'Sign out',

    // The blue side of the sign-in pages (desktop).
    'side' => [
        'label' => 'About TEOS',
        'promise' => 'TEOS does 90% of your paperwork.',
        'point_attendance' => 'Take the register in one tap per learner',
        'point_scan' => 'Photograph mark lists instead of typing them',
        'point_sba' => 'See SBA gaps before the KNEC deadline',
    ],

    'reset' => [
        'link' => 'Forgot password?',
        'title' => 'Forgot your password?',
        'intro' => 'Enter your phone number. If it has a TEOS account, we will send you a code to choose a new password.',
        'send_code' => 'Send code',
        'back_to_login' => 'Back to sign in',
        'code_sent_if_account' => "If this number has a TEOS account, we've sent a code.",
        'code_intro' => 'If :phone has a TEOS account, we sent it a 6-digit code. It expires in :minutes minutes.',
        'verified' => 'Code accepted. Choose a new password.',
        'new_title' => 'Choose a new password',
        'save' => 'Save and sign in',
        'done' => 'Your password has been changed and you are signed in.',
        'expired' => 'This reset has expired. Please start again.',
        'too_many' => 'Too many resets from this network. Try again in :minutes minutes.',
        'sms_message' => "Your TEOS password reset code is :code. It expires in :minutes minutes. If you didn't ask for this, ignore this message.",
    ],

    'change_password' => [
        'title' => 'Change password',
        'current_password' => 'Current password',
        'password' => 'New password',
        'password_help' => 'At least 8 characters. Not your phone number.',
        'password_confirmation' => 'Type the new password again',
        'submit' => 'Save new password',
    ],
];
