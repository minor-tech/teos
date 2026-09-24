<?php

// app/Actions/Auth/ChangePassword.php

namespace App\Actions\Auth;

use App\Events\PasswordChanged;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Saves a new (already validated) password.
 *
 * A new remember token and the changed password hash sign the user out on
 * every other device (see AuthenticateSession in bootstrap/app.php).
 */
class ChangePassword
{
    public function handle(User $user, string $newPassword): void
    {
        $user->forceFill([
            'password' => $newPassword,
            'must_change_password' => false,
            'password_changed_at' => now(),
            'remember_token' => Str::random(60),
        ])->save();

        PasswordChanged::dispatch($user);
    }
}
