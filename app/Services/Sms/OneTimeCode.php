<?php

// app/Services/Sms/OneTimeCode.php

namespace App\Services\Sms;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * 6-digit SMS codes, shared by signup and password reset. The record (a model with a
 * `phone` and the otp_* columns) keeps only a hash of the code.
 *
 * Settings: config('teos.signup.code_minutes'), max_code_attempts, resend_seconds.
 */
class OneTimeCode
{
    public function __construct(private SmsQuota $quota, private SmsSender $sms) {}

    /**
     * Makes a new code, stores its hash and sends it within the SMS limits.
     *
     * @param  string  $messageKey  Lang key for the SMS text; receives :code and :minutes.
     * @param  bool  $deliver  False when there is no account to send to: everything else happens the
     *                         same (limits, timing, a code nobody knows), so the screens reveal nothing.
     *
     * @throws ValidationException on $field when a limit or the resend wait applies
     */
    public function send(Model $record, string $messageKey, bool $isResend = false, string $field = 'code', bool $deliver = true): void
    {
        $sentAt = $record->getAttribute('otp_sent_at');

        if ($isResend && $sentAt !== null) {
            $wait = (int) config('teos.signup.resend_seconds') - (int) $sentAt->diffInSeconds(now());

            if ($wait > 0) {
                throw ValidationException::withMessages([$field => __('otp.resend_wait', ['seconds' => $wait])]);
            }
        }

        $phone = (string) $record->getAttribute('phone');
        $this->quota->ensureCanSend($phone, $field);

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $minutes = (int) config('teos.signup.code_minutes');

        $record->forceFill([
            'otp_hash' => Hash::make($code),
            'otp_expires_at' => now()->addMinutes($minutes),
            'otp_attempts' => 0,
            'otp_sent_at' => now(),
            'otp_sends' => (int) $record->getAttribute('otp_sends') + 1,
        ])->save();

        if ($deliver) {
            $this->sms->send($phone, __($messageKey, ['code' => $code, 'minutes' => $minutes]));
        }

        $this->quota->hit($phone);
    }

    /**
     * True for the right code; false for a wrong one (the try is counted).
     *
     * @throws ValidationException when the code is locked (too many tries) or expired
     */
    public function check(Model $record, string $code): bool
    {
        $hash = $record->getAttribute('otp_hash');

        if ($hash === null || (int) $record->getAttribute('otp_attempts') >= $this->maxAttempts()) {
            throw ValidationException::withMessages(['code' => __('otp.code_locked')]);
        }

        $expiresAt = $record->getAttribute('otp_expires_at');

        if ($expiresAt === null || $expiresAt->isPast()) {
            throw ValidationException::withMessages(['code' => __('otp.code_expired')]);
        }

        if (Hash::check(trim($code), $hash)) {
            return true;
        }

        $record->forceFill(['otp_attempts' => (int) $record->getAttribute('otp_attempts') + 1])->save();

        return false;
    }

    /**
     * The message for a wrong code, with the tries left.
     */
    public function wrongCode(Model $record): ValidationException
    {
        $left = $this->maxAttempts() - (int) $record->getAttribute('otp_attempts');

        return ValidationException::withMessages([
            'code' => $left > 0 ? trans_choice('otp.code_wrong', $left, ['count' => $left]) : __('otp.code_locked'),
        ]);
    }

    private function maxAttempts(): int
    {
        return (int) config('teos.signup.max_code_attempts');
    }
}
