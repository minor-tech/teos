<?php

// app/Policies/SchoolClassPolicy.php

namespace App\Policies;

use App\Enums\Permission;
use App\Enums\SchoolStatus;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Teacher-mode schools, workspaces and unconfirmed members: each teacher manages their own classes.
 * Claimed schools: the school admin manages all the school's classes; confirmed teachers only see them.
 * Another school's class answers 404.
 */
class SchoolClassPolicy
{
    /**
     * A school admin of a claimed school, managing all its classes.
     */
    public static function managesSchoolClasses(User $user): bool
    {
        return $user->checkPermissionTo(Permission::ClassesManage->value)
            && ! $user->awaiting_approval
            && $user->school?->status === SchoolStatus::Claimed;
    }

    /**
     * A teacher who keeps their own private classes.
     */
    public static function managesOwnClasses(User $user): bool
    {
        if (! $user->checkPermissionTo(Permission::ClassesManageOwn->value) || $user->school === null) {
            return false;
        }

        return $user->awaiting_approval || $user->school->is_personal || $user->school->status !== SchoolStatus::Claimed;
    }

    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo(Permission::ClassesManageOwn->value)
            || $user->checkPermissionTo(Permission::ClassesManage->value);
    }

    public function create(User $user): bool
    {
        return self::managesSchoolClasses($user) || self::managesOwnClasses($user);
    }

    public function update(User $user, SchoolClass $class): Response
    {
        if ($user->school_id !== $class->school_id) {
            return Response::denyAsNotFound();
        }

        if (self::managesSchoolClasses($user)) {
            return Response::allow();
        }

        return $class->owner_id === $user->id && self::managesOwnClasses($user)
            ? Response::allow()
            : Response::deny();
    }

    public function delete(User $user, SchoolClass $class): Response
    {
        return $this->update($user, $class);
    }
}
