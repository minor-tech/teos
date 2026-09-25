<?php

// app/Policies/LearnerPolicy.php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Learner;
use App\Models\User;
use App\Policies\Concerns\SplitsSchoolAndOwnRecords;
use Illuminate\Auth\Access\Response;

/**
 * Same split as classes. Teacher-mode schools, workspaces and unconfirmed members: each teacher
 * manages their own learners. Claimed schools: the school admin manages all the school's learners;
 * confirmed teachers only see them. Another school's learner answers 404.
 */
class LearnerPolicy
{
    use SplitsSchoolAndOwnRecords;

    /**
     * A school admin of a claimed school, managing all its learners.
     */
    public static function managesSchoolLearners(User $user): bool
    {
        return self::managesForSchool($user, Permission::LearnersManage);
    }

    /**
     * A teacher who keeps their own private learners.
     */
    public static function managesOwnLearners(User $user): bool
    {
        return self::managesOwn($user, Permission::LearnersManageOwn);
    }

    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo(Permission::LearnersManageOwn->value)
            || $user->checkPermissionTo(Permission::LearnersManage->value);
    }

    public function create(User $user): bool
    {
        return self::managesSchoolLearners($user) || self::managesOwnLearners($user);
    }

    public function update(User $user, Learner $learner): Response
    {
        if ($user->school_id !== $learner->school_id) {
            return Response::denyAsNotFound();
        }

        if (self::managesSchoolLearners($user)) {
            return Response::allow();
        }

        return $learner->owner_id === $user->id && self::managesOwnLearners($user)
            ? Response::allow()
            : Response::deny();
    }

    public function delete(User $user, Learner $learner): Response
    {
        return $this->update($user, $learner);
    }
}
