<?php

// app/Actions/Users/SetUserActive.php

namespace App\Actions\Users;

use App\Events\UserActivationChanged;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Activates or deactivates a user. A deactivated user is signed out on their next request.
 */
class SetUserActive
{
    public function handle(User $actor, User $user, bool $active): User
    {
        Gate::forUser($actor)->authorize('setActive', $user);

        if ($user->is_active === $active) {
            return $user;
        }

        $user->forceFill(['is_active' => $active])->save();

        UserActivationChanged::dispatch($actor, $user, $active);

        return $user;
    }
}
