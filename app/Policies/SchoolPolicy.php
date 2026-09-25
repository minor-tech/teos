<?php

// app/Policies/SchoolPolicy.php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\School;
use App\Models\User;

/**
 * Schools are managed by the super admin only. Status and plan change only through
 * App\Actions\Schools\ChangeSchoolStatus and ChangeSchoolPlan, which check these abilities.
 */
class SchoolPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->checkPermissionTo(Permission::SchoolsViewAny->value);
    }

    public function changeStatus(User $actor, School $school): bool
    {
        return $actor->checkPermissionTo(Permission::SchoolsChangeStatus->value);
    }

    public function merge(User $actor): bool
    {
        return $actor->checkPermissionTo(Permission::SchoolsMerge->value);
    }

    public function changePlan(User $actor, School $school): bool
    {
        return $actor->checkPermissionTo(Permission::SchoolsChangePlan->value);
    }
}
