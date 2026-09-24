<?php

// lang/en/signup.php

return [
    'title' => 'Create your account',
    'intro' => 'Set up TEOS in two minutes. We will send a code to your phone.',
    'have_account' => 'Already have an account?',
    'sign_in' => 'Sign in',
    'create_account' => 'New to TEOS? Create an account',

    'name' => 'Full name',
    'phone' => 'Phone number',
    'phone_help' => 'We will send a 6-digit code to this number.',
    'tsc_number' => 'TSC number (optional)',
    'tsc_number_help' => 'Digits only.',
    'tsc_number_format' => 'A TSC number has digits only (up to 10).',
    'password' => 'Password',
    'password_help' => 'At least 8 characters. Not your phone number.',
    'submit' => 'Send code',

    'verify_title' => 'Enter the code',
    'verify_intro' => 'We sent a 6-digit code to :phone. It expires in :minutes minutes.',
    'code' => '6-digit code',
    'verify_submit' => 'Verify',
    'resend' => 'Send a new code',
    'wrong_number' => 'Wrong number? Start again',

    'verified' => 'Phone verified.',
    'verified_next' => 'Your phone is verified. Next: choose your school.',
    'verified_next_soon' => 'Choosing your school is coming in the next update.',

    'code_sent' => 'We sent a code to :phone.',
    'code_wrong' => '{1} That code is not right. 1 try left.|[2,*] That code is not right. :count tries left.',
    'code_expired' => 'This code has expired. Send a new code.',
    'code_locked' => 'Too many wrong codes. Send a new code.',
    'resend_wait' => 'Please wait :seconds seconds before asking for a new code.',
    'too_many_codes' => 'Too many codes sent to this number. Try again in :minutes minutes.',
    'too_many_signups' => 'Too many signups from this network. Try again in :minutes minutes.',
    'sms_unavailable' => "We can't send codes right now. Please try again later.",
    'expired' => 'Your signup expired. Please start again.',
    'phone_taken' => 'This number already has a TEOS account. Sign in instead.',

    'sms_message' => 'Your TEOS code is :code. It expires in :minutes minutes. Do not share it.',
];
