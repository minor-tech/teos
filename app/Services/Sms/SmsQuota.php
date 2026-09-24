<?php

// app/Services/Sms/SmsQuota.php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Keeps SMS costs within the limits in config/teos.php:
 * per phone per hour, per phone per day, and a daily cap for all of TEOS.
 */
class SmsQuota
{
    private const HOUR = 3600;

    private const DAY = 86400;

    /**
     * @throws ValidationException on the given form field when a limit is reached
     */
    public function ensureCanSend(string $phone, string $field): void
    {
        $limits = [
            [$this->hourKey($phone), (int) config('teos.sms.per_phone_per_hour')],
            [$this->dayKey($phone), (int) config('teos.sms.per_phone_per_day')],
        ];

        foreach ($limits as [$key, $max]) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                throw ValidationException::withMessages([
                    $field => __('signup.too_many_codes', ['minutes' => (int) ceil(RateLimiter::availableIn($key) / 60)]),
                ]);
            }
        }

        if (RateLimiter::tooManyAttempts($this->capKey(), (int) config('teos.sms.daily_cap'))) {
            Log::warning('TEOS daily SMS cap reached; signup codes are paused.');

            throw ValidationException::withMessages([$field => __('signup.sms_unavailable')]);
        }
    }

    public function hit(string $phone): void
    {
        RateLimiter::hit($this->hourKey($phone), self::HOUR);
        RateLimiter::hit($this->dayKey($phone), self::DAY);
        RateLimiter::hit($this->capKey(), self::DAY);
    }

    private function hourKey(string $phone): string
    {
        return 'sms:phone-hour:'.sha1($phone);
    }

    private function dayKey(string $phone): string
    {
        return 'sms:phone-day:'.sha1($phone);
    }

    private function capKey(): string
    {
        return 'sms:daily-cap';
    }
}
