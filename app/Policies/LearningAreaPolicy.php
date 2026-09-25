<?php

// app/Policies/LearningAreaPolicy.php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\LearningArea;
use App\Models\Strand;
use App\Models\SubStrand;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Two lists:
 * - the optional central list (no school): super admin only (`manage`);
 * - each school's own list: everyone at the school who sets up classes can see it and add to it;
 *   changing or deleting an entry is for whoever added it, and for the school admins of a claimed school.
 */
class LearningAreaPolicy
{
    public function manage(User $actor): bool
    {
        return $actor->checkPermissionTo(Permission::CurriculumManage->value);
    }

    public function viewAny(User $user): bool
    {
        return $user->school_id !== null && app(SchoolClassPolicy::class)->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    /**
     * Rename, renumber or delete the learning area itself, or one of its strands or sub-strands.
     */
    public function change(User $user, LearningArea $area, LearningArea|Strand|SubStrand|null $item = null): Response
    {
        if ($area->school_id === null || $area->school_id !== $user->school_id) {
            return Response::denyAsNotFound();
        }

        if (! $this->viewAny($user)) {
            return Response::deny();
        }

        return SchoolClassPolicy::managesSchoolClasses($user) || ($item ?? $area)->created_by === $user->id
            ? Response::allow()
            : Response::deny(__('curriculum.not_yours'));
    }
}
