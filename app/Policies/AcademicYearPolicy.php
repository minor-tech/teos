<?php

// app/Policies/AcademicYearPolicy.php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\User;

/**
 * The national calendar is kept by the super admin only.
 */
class AcademicYearPolicy
{
    public function manage(User $actor): bool
    {
        return $actor->checkPermissionTo(Permission::CalendarManage->value);
    }
}
