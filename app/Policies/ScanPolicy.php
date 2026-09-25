<?php

// app/Policies/ScanPolicy.php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Scan;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * A scan is private to the teacher who took it, even in a claimed school: anyone else (a colleague,
 * the school admin, another school) is answered 404.
 */
class ScanPolicy
{
    public function create(User $user): bool
    {
        return $user->school_id !== null && $user->checkPermissionTo(Permission::ScansUse->value);
    }

    public function view(User $user, Scan $scan): Response
    {
        return $scan->user_id === $user->id && $scan->school_id === $user->school_id
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function update(User $user, Scan $scan): Response
    {
        return $this->view($user, $scan);
    }
}
