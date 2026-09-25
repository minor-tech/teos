<?php

// app/Policies/Concerns/SplitsSchoolAndOwnRecords.php

namespace App\Policies\Concerns;

use App\Enums\Permission;
use App\Enums\SchoolStatus;
use App\Models\User;

/**
 * The one rule for records a teacher can keep privately or a school admin can keep for the school
 * (classes, learners): claimed school admins manage the school's records; teachers in teacher-mode
 * schools, personal workspaces, or not yet confirmed manage their own.
 */
trait SplitsSchoolAndOwnRecords
{
    protected static function managesForSchool(User $user, Permission $permission): bool
    {
        return $user->checkPermissionTo($permission->value)
            && ! $user->awaiting_approval
            && $user->school?->status === SchoolStatus::Claimed;
    }

    protected static function managesOwn(User $user, Permission $permission): bool
    {
        if (! $user->checkPermissionTo($permission->value) || $user->school === null) {
            return false;
        }

        return $user->awaiting_approval || $user->school->is_personal || $user->school->status !== SchoolStatus::Claimed;
    }
}
