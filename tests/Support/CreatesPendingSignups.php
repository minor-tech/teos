<?php

// tests/Support/CreatesPendingSignups.php

namespace Tests\Support;

use App\Http\Controllers\SignupController;
use App\Models\PendingSignup;

/**
 * Puts a signup in progress into the test session, as if steps 1 and 2 were done.
 */
trait CreatesPendingSignups
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function pendingSignupInSession(bool $verified = true, array $attributes = []): PendingSignup
    {
        $signup = new PendingSignup;
        $signup->forceFill([
            'name' => 'Amina Wanjiru',
            'phone' => '+254712345678',
            'tsc_number' => '123456',
            'password' => 'secret-pass-1',
            'terms_version' => 'v1-draft',
            'privacy_version' => 'v1-draft',
            'legal_accepted_at' => now(),
            'phone_verified_at' => $verified ? now() : null,
            'expires_at' => now()->addHour(),
            ...$attributes,
        ])->save();

        $this->withSession([SignupController::SESSION_KEY => $signup->id]);

        return $signup;
    }
}
