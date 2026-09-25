<?php

// app/Actions/Signup/VerifySignupCode.php

namespace App\Actions\Signup;

use App\Models\PendingSignup;
use App\Models\User;
use App\Services\Sms\OneTimeCode;
use App\Support\Audit;
use Illuminate\Validation\ValidationException;

/**
 * Step 2 of signup: checks the code. Five wrong tries cancel the code.
 */
class VerifySignupCode
{
    /** The phone is verified and has no account yet: continue to the school step. */
    public const VERIFIED = 'verified';

    /** The phone is verified but already has an account: the pending signup is deleted. */
    public const PHONE_TAKEN = 'phone_taken';

    public function __construct(private OneTimeCode $oneTimeCode) {}

    /**
     * @return self::VERIFIED|self::PHONE_TAKEN
     *
     * @throws ValidationException
     */
    public function handle(PendingSignup $signup, string $code): string
    {
        if ($signup->isVerified()) {
            return self::VERIFIED;
        }

        if (! $this->oneTimeCode->check($signup, $code)) {
            Audit::record('signup.failed', details: ['phone' => $signup->phone, 'reason' => 'wrong_code']);

            throw $this->oneTimeCode->wrongCode($signup);
        }

        if (User::query()->where('phone', $signup->phone)->exists()) {
            Audit::record('signup.failed', details: ['phone' => $signup->phone, 'reason' => 'phone_taken']);
            $signup->delete();

            return self::PHONE_TAKEN;
        }

        $signup->forceFill(['phone_verified_at' => now(), 'otp_hash' => null])->save();

        Audit::record('signup.verified', details: ['phone' => $signup->phone]);

        return self::VERIFIED;
    }
}
