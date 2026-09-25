<?php

// app/Policies/SchoolClaimPolicy.php

namespace App\Policies;

use App\Enums\Permission;
use App\Enums\SchoolStatus;
use App\Models\School;
use App\Models\SchoolClaim;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * A teacher may ask to manage their own teacher-mode school, and cancel their own pending request.
 * Someone else's claim answers 404, even at the same school.
 */
class SchoolClaimPolicy
{
    public function create(User $user, School $school): Response
    {
        if (! $user->checkPermissionTo(Permission::SchoolsRequestClaim->value)) {
            return Response::deny();
        }

        if ($user->school_id !== $school->id) {
            return Response::denyAsNotFound();
        }

        return $school->status === SchoolStatus::TeacherMode && ! $school->is_personal
            ? Response::allow()
            : Response::deny(__('schools.claim.not_available'));
    }

    public function approve(User $user, SchoolClaim $claim): Response
    {
        if (! $user->checkPermissionTo(Permission::SchoolsApproveClaims->value)) {
            return Response::deny();
        }

        if (! $claim->isPending()) {
            return Response::deny(__('schools.claim.not_pending'));
        }

        return $claim->school->status === SchoolStatus::TeacherMode
            ? Response::allow()
            : Response::deny(__('admin.claims.school_not_available'));
    }

    public function reject(User $user, SchoolClaim $claim): Response
    {
        if (! $user->checkPermissionTo(Permission::SchoolsApproveClaims->value)) {
            return Response::deny();
        }

        return $claim->isPending() ? Response::allow() : Response::deny(__('schools.claim.not_pending'));
    }

    public function cancel(User $user, SchoolClaim $claim): Response
    {
        if ($claim->user_id !== $user->id) {
            return Response::denyAsNotFound();
        }

        return $claim->isPending() ? Response::allow() : Response::deny(__('schools.claim.not_pending'));
    }
}
