<?php

// app/Actions/Signup/SendSignupCode.php

namespace App\Actions\Signup;

use App\Models\PendingSignup;
use App\Services\Sms\OneTimeCode;
use App\Support\Audit;
use Illuminate\Validation\ValidationException;

/**
 * Sends a new 6-digit signup code, within the SMS limits.
 */
class SendSignupCode
{
    public function __construct(private OneTimeCode $oneTimeCode) {}

    /**
     * @throws ValidationException
     */
    public function handle(PendingSignup $signup, bool $isResend = false, string $field = 'code'): void
    {
        $this->oneTimeCode->send($signup, 'signup.sms_message', $isResend, $field);

        Audit::record('signup.code_sent', details: ['phone' => $signup->phone]);
    }
}
