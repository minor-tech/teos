<?php

// app/Actions/Users/AssignRole.php

namespace App\Actions\Users;

use App\Enums\Role;
use App\Events\UserRoleChanged;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\Gate;

/**
 * Gives a school role to a user. The super-admin role is never given here
 * (only by teos:create-super-admin), and school roles need a school.
 */
class AssignRole
{
    public function handle(User $actor, User $user, Role $role): User
    {
        Gate::forUser($actor)->authorize('assignRole', [$user, $role]);

        if ($user->school_id === null) {
            throw new DomainException('A school role needs a user who belongs to a school.');
        }

        if ($user->hasRole($role->value)) {
            return $user;
        }

        $user->assignRole($role->value);

        UserRoleChanged::dispatch($actor, $user, $role, true);

        return $user;
    }
}
