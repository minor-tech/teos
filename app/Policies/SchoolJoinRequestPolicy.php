<?php

// app/Policies/SchoolJoinRequestPolicy.php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\SchoolJoinRequest;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Only a school admin of the same school decides a join request. Another school's request answers 404.
 */
class SchoolJoinRequestPolicy
{
    public function decide(User $admin, SchoolJoinRequest $request): Response
    {
        if (! $admin->checkPermissionTo(Permission::SchoolMembersApprove->value)) {
            return Response::deny();
        }

        if ($admin->school_id !== $request->school_id) {
            return Response::denyAsNotFound();
        }

        return $request->isPending() ? Response::allow() : Response::deny(__('schools.join.not_pending'));
    }
}
