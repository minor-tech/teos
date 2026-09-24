<?php

// app/Events/UserRoleChanged.php

namespace App\Events;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A role was given to or removed from a user. Recorded in the audit log (Batch 4).
 * The actor is null when the change came from a console command.
 */
class UserRoleChanged
{
    use Dispatchable;

    public function __construct(
        public ?User $actor,
        public User $user,
        public Role $role,
        public bool $given,
    ) {}
}
