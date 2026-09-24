<?php

// app/Services/Sms/SmsSender.php

namespace App\Services\Sms;

/**
 * Sends one SMS. The driver is chosen by TEOS_SMS_DRIVER (config/teos.php).
 * Callers go through SmsQuota first so costs stay within the limits.
 */
interface SmsSender
{
    /**
     * @param  string  $phone  In stored form (+254…).
     */
    public function send(string $phone, string $message): void;
}
