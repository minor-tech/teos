<?php

// app/Policies/LearningAreaPolicy.php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\User;

/**
 * The national curriculum is kept by the super admin only.
 */
class LearningAreaPolicy
{
    public function manage(User $actor): bool
    {
        return $actor->checkPermissionTo(Permission::CurriculumManage->value);
    }
}
