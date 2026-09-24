<?php

// app/Actions/Users/RemoveRole.php

namespace App\Actions\Users;

use App\Enums\Role;
use App\Events\UserRoleChanged;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Removes a school role from a user. The super-admin role is never removed here.
 */
class RemoveRole
{
    public function handle(User $actor, User $user, Role $role): User
    {
        Gate::forUser($actor)->authorize('removeRole', [$user, $role]);

        if (! $user->hasRole($role->value)) {
            return $user;
        }

        $user->removeRole($role->value);

        UserRoleChanged::dispatch($actor, $user, $role, false);

        return $user;
    }
}
