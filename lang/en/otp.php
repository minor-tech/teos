<?php

// lang/en/otp.php
// Messages for SMS codes, shared by signup and password reset.

return [
    'code_wrong' => '{1} That code is not right. 1 try left.|[2,*] That code is not right. :count tries left.',
    'code_expired' => 'This code has expired. Send a new code.',
    'code_locked' => 'Too many wrong codes. Send a new code.',
    'resend_wait' => 'Please wait :seconds seconds before asking for a new code.',
    'too_many_codes' => 'Too many codes sent to this number. Try again in :minutes minutes.',
    'sms_unavailable' => "We can't send codes right now. Please try again later.",
];
