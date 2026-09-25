<?php

// app/Actions/Auth/VerifyResetCode.php

namespace App\Actions\Auth;

use App\Models\PasswordResetCode;
use App\Services\Sms\OneTimeCode;
use App\Support\Audit;
use Illuminate\Validation\ValidationException;

/**
 * Step 2 of "forgot password": checks the code. Five wrong tries cancel it.
 * For a number without a usable account nobody knows the code, so it's always "not right".
 */
class VerifyResetCode
{
    public function __construct(private OneTimeCode $oneTimeCode) {}

    /**
     * @throws ValidationException
     */
    public function handle(PasswordResetCode $reset, string $code): void
    {
        if ($reset->isVerified()) {
            return;
        }

        if (! $this->oneTimeCode->check($reset, $code)) {
            Audit::record('user.password_reset_failed', null, $reset->user, ['phone' => $reset->phone, 'reason' => 'wrong_code']);

            throw $this->oneTimeCode->wrongCode($reset);
        }

        $reset->forceFill(['verified_at' => now(), 'otp_hash' => null])->save();
    }
}
