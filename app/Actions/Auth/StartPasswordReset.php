<?php

// app/Actions/Auth/StartPasswordReset.php

namespace App\Actions\Auth;

use App\Enums\SchoolStatus;
use App\Models\PasswordResetCode;
use App\Models\User;
use App\Rules\KenyanPhone;
use App\Services\Sms\OneTimeCode;
use App\Support\Audit;
use App\Support\PhoneNumber;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Step 1 of "forgot password": a code is sent only to a usable account, but every number
 * gets the same answer and the same screens, so this can't be used to find accounts.
 * Super admins, deactivated users and users of suspended or missing schools get no SMS.
 */
class StartPasswordReset
{
    public const MAX_PER_IP_PER_HOUR = 10;

    public const RESET_MINUTES = 30;

    public function __construct(private OneTimeCode $oneTimeCode) {}

    /**
     * @throws ValidationException
     */
    public function handle(string $phoneInput, string $ip, ?string $previousResetId = null): PasswordResetCode
    {
        $this->ensureIpNotLimited($ip);

        $phone = PhoneNumber::normalise($phoneInput);

        Validator::make(['phone' => $phone ?? $phoneInput], ['phone' => ['required', 'string', new KenyanPhone]])->validate();

        $user = User::query()->where('phone', $phone)->first();
        $usable = $user !== null && self::canReset($user);

        return DB::transaction(function () use ($phone, $user, $usable, $previousResetId): PasswordResetCode {
            if ($previousResetId !== null) {
                PasswordResetCode::query()->whereKey($previousResetId)->delete();
            }

            $reset = new PasswordResetCode;
            $reset->forceFill([
                'user_id' => $usable ? $user->id : null,
                'phone' => $phone,
                'expires_at' => now()->addMinutes(self::RESET_MINUTES),
            ])->save();

            $this->oneTimeCode->send($reset, 'auth.reset.sms_message', field: 'phone', deliver: $usable);

            Audit::record('user.password_reset_requested', null, $user, ['phone' => $phone, 'sent' => $usable]);

            return $reset;
        });
    }

    /**
     * Only ordinary, active users with a working school can reset by SMS.
     */
    public static function canReset(User $user): bool
    {
        return $user->is_active
            && ! $user->isSuperAdmin()
            && $user->hasValidSchool()
            && $user->school?->status !== SchoolStatus::Suspended;
    }

    /**
     * @throws ValidationException
     */
    private function ensureIpNotLimited(string $ip): void
    {
        $key = 'password-reset:ip:'.sha1($ip);

        if (RateLimiter::tooManyAttempts($key, self::MAX_PER_IP_PER_HOUR)) {
            throw ValidationException::withMessages([
                'phone' => __('auth.reset.too_many', ['minutes' => (int) ceil(RateLimiter::availableIn($key) / 60)]),
            ]);
        }

        RateLimiter::hit($key, 3600);
    }
}
