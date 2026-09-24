<?php

// app/Actions/Signup/SendSignupCode.php

namespace App\Actions\Signup;

use App\Models\PendingSignup;
use App\Services\Sms\SmsQuota;
use App\Services\Sms\SmsSender;
use App\Support\Audit;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Sends a new 6-digit code for a pending signup, within the SMS limits.
 * The code is stored only as a hash.
 */
class SendSignupCode
{
    public function __construct(private SmsQuota $quota, private SmsSender $sms) {}

    /**
     * @param  bool  $isResend  Resends must wait config('teos.signup.resend_seconds') after the last code.
     *
     * @throws ValidationException
     */
    public function handle(PendingSignup $signup, bool $isResend = false, string $field = 'code'): void
    {
        if ($isResend && $signup->otp_sent_at !== null) {
            $wait = (int) config('teos.signup.resend_seconds') - (int) $signup->otp_sent_at->diffInSeconds(now());

            if ($wait > 0) {
                throw ValidationException::withMessages([$field => __('signup.resend_wait', ['seconds' => $wait])]);
            }
        }

        $this->quota->ensureCanSend($signup->phone, $field);

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $signup->forceFill([
            'otp_hash' => Hash::make($code),
            'otp_expires_at' => now()->addMinutes((int) config('teos.signup.code_minutes')),
            'otp_attempts' => 0,
            'otp_sent_at' => now(),
            'otp_sends' => $signup->otp_sends + 1,
        ])->save();

        $this->sms->send($signup->phone, __('signup.sms_message', [
            'code' => $code,
            'minutes' => (int) config('teos.signup.code_minutes'),
        ]));
        $this->quota->hit($signup->phone);

        Audit::record('signup.code_sent', details: ['phone' => $signup->phone]);
    }
}
