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

    'school_title' => 'Choose your school',
    'school_intro' => 'Pick your county, then type part of your school\'s name.',
    'county' => 'County',
    'county_placeholder' => 'Choose your county',
    'search' => 'School name',
    'search_help' => 'Type at least 2 letters.',
    'search_submit' => 'Search',
    'searching' => 'Searching…',
    'no_results' => 'No school found with that name in this county.',
    'join' => 'This is my school',
    'cant_find' => "Can't find your school?",
    'add_school' => 'Add your school',

    'create_title' => 'Add your school',
    'create_intro' => 'Check the name carefully so colleagues can find it.',
    'school_name' => 'School name',
    'school_name_help' => 'The full name, e.g. Kamukunji Junior School.',
    'sub_county' => 'Sub-county (optional)',
    'type' => 'Type',
    'type_placeholder' => 'Public or private?',
    'knec_code' => 'KNEC code (optional)',
    'knec_code_help' => 'Helps colleagues find the right school.',
    'create_submit' => 'Add school and finish',
    'back_to_search' => 'Back to search',

    'school_exists' => 'This school is already on TEOS.',
    'school_exists_intro' => 'A school with this name is already on TEOS in this county. Join it instead:',
    'school_similar' => 'We found schools with similar names.',
    'school_similar_intro' => 'Is your school one of these?',
    'school_different' => 'No, mine is a different school. Add it anyway',
    'school_not_found' => 'That school is not available. Please search again.',
    'knec_code_taken' => 'This KNEC code is already used by another school on TEOS. Search for it instead.',

    'welcome' => 'Welcome to TEOS, :name.',

    'sms_message' => 'Your TEOS code is :code. It expires in :minutes minutes. Do not share it.',
];
