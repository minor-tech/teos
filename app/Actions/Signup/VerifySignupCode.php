<?php

// app/Actions/Signup/VerifySignupCode.php

namespace App\Actions\Signup;

use App\Models\PendingSignup;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Facades\Hash;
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

        $maxAttempts = (int) config('teos.signup.max_code_attempts');

        if ($signup->otp_hash === null || $signup->otp_attempts >= $maxAttempts) {
            throw ValidationException::withMessages(['code' => __('signup.code_locked')]);
        }

        if ($signup->otp_expires_at === null || $signup->otp_expires_at->isPast()) {
            throw ValidationException::withMessages(['code' => __('signup.code_expired')]);
        }

        if (! Hash::check(trim($code), $signup->otp_hash)) {
            $signup->forceFill(['otp_attempts' => $signup->otp_attempts + 1])->save();
            $left = $maxAttempts - $signup->otp_attempts;

            Audit::record('signup.failed', details: ['phone' => $signup->phone, 'reason' => 'wrong_code']);

            throw ValidationException::withMessages([
                'code' => $left > 0 ? trans_choice('signup.code_wrong', $left, ['count' => $left]) : __('signup.code_locked'),
            ]);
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
