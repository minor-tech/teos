<?php

// app/Actions/Auth/ResetPassword.php

namespace App\Actions\Auth;

use App\Models\PasswordResetCode;
use App\Models\User;
use App\Rules\NotPhoneNumber;
use App\Support\Audit;
use Closure;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/**
 * Step 3 of "forgot password": saves the new password through ChangePassword
 * (so every other device is signed out) and ends the reset.
 */
class ResetPassword
{
    public function __construct(private ChangePassword $changePassword) {}

    /**
     * @throws ValidationException
     */
    public function handle(PasswordResetCode $reset, string $newPassword): User
    {
        $user = $reset->user;

        if (! $reset->isVerified() || $reset->isExpired() || $user === null || ! StartPasswordReset::canReset($user)) {
            throw ValidationException::withMessages(['password' => __('auth.reset.expired')]);
        }

        Validator::make(['password' => $newPassword], [
            'password' => [
                'required',
                'string',
                Password::defaults(),
                new NotPhoneNumber($user->phone),
                function (string $attribute, mixed $value, Closure $fail) use ($user): void {
                    if (is_string($value) && Hash::check($value, $user->password)) {
                        $fail(__('validation.not_current_password'));
                    }
                },
            ],
        ])->validate();

        $this->changePassword->handle($user, $newPassword);
        $reset->delete();

        Audit::record('user.password_reset', $user, $user);

        return $user;
    }
}
