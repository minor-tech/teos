<?php

// app/Services/Sms/LogSmsSender.php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Log;

/**
 * Writes each SMS to the Laravel log instead of sending it.
 * For local development and until a real provider is chosen. Never use in production:
 * the log would contain signup codes.
 */
class LogSmsSender implements SmsSender
{
    public function send(string $phone, string $message): void
    {
        Log::info("[SMS to {$phone}] {$message}");
    }
}
