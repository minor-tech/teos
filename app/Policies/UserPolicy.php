<?php

// app/Policies/UserPolicy.php

namespace App\Policies;

use App\Enums\Permission;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Who may see and manage other users.
 *
 * - A user from another school is answered with 404, so its existence is not revealed.
 * - Nobody manages themselves, and nobody manages a super admin.
 * - A school admin manages only teachers and deputy principals in their own school.
 */
class UserPolicy
{
    public function view(User $actor, User $target): Response
    {
        return $this->check($actor, $target, Permission::UsersView, allowSelf: true);
    }

    public function setActive(User $actor, User $target): Response
    {
        return $this->check($actor, $target, Permission::UsersActivate);
    }

    public function assignRole(User $actor, User $target, Role $role): Response
    {
        return $this->changeRole($actor, $target, $role);
    }

    public function removeRole(User $actor, User $target, Role $role): Response
    {
        return $this->changeRole($actor, $target, $role);
    }

    private function changeRole(User $actor, User $target, Role $role): Response
    {
        $response = $this->check($actor, $target, Permission::UsersChangeRole);

        if ($response->denied()) {
            return $response;
        }

        // super-admin is only given by the teos:create-super-admin command.
        if ($role === Role::SuperAdmin) {
            return Response::deny();
        }

        if (! $actor->isSuperAdmin() && ! in_array($role, Role::managedBySchoolAdmin(), true)) {
            return Response::deny();
        }

        return Response::allow();
    }

    private function check(User $actor, User $target, Permission $permission, bool $allowSelf = false): Response
    {
        if (! $actor->isSuperAdmin() && $actor->school_id !== $target->school_id) {
            return Response::denyAsNotFound();
        }

        if (! $actor->checkPermissionTo($permission->value)) {
            return Response::deny();
        }

        if ($actor->is($target)) {
            return $allowSelf ? Response::allow() : Response::deny();
        }

        if ($target->isSuperAdmin()) {
            return Response::deny();
        }

        if (! $actor->isSuperAdmin() && $target->hasRole(Role::SchoolAdmin->value)) {
            return Response::deny();
        }

        return Response::allow();
    }
}
