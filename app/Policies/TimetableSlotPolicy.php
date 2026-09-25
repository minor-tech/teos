<?php

// app/Policies/TimetableSlotPolicy.php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\User;

/**
 * A timetable is a teacher's own: every teacher with a school keeps theirs, and only theirs
 * (the actions always work on the signed-in teacher's slots).
 */
class TimetableSlotPolicy
{
    public function create(User $user): bool
    {
        return $user->school_id !== null && $user->checkPermissionTo(Permission::TimetableOwn->value);
    }
}
