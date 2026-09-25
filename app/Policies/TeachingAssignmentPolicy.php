<?php

// app/Policies/TeachingAssignmentPolicy.php

namespace App\Policies;

use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Assignments are part of setting up classes, so they follow the class rules and permissions:
 * own-records teachers choose what they teach in their own classes; a claimed school's admin assigns
 * teachers to the school's classes; confirmed teachers only see what they teach.
 */
class TeachingAssignmentPolicy
{
    public function viewAny(User $user): bool
    {
        return app(SchoolClassPolicy::class)->viewAny($user);
    }

    public function create(User $user): bool
    {
        return SchoolClassPolicy::managesSchoolClasses($user) || SchoolClassPolicy::managesOwnClasses($user);
    }

    public function delete(User $user, TeachingAssignment $assignment): Response
    {
        if ($user->school_id !== $assignment->school_id) {
            return Response::denyAsNotFound();
        }

        if (SchoolClassPolicy::managesSchoolClasses($user)) {
            return Response::allow();
        }

        return $assignment->owner_id === $user->id && SchoolClassPolicy::managesOwnClasses($user)
            ? Response::allow()
            : Response::deny();
    }
}
