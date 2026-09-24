<?php

// app/Events/UserActivationChanged.php

namespace App\Events;

use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A user was activated or deactivated. Recorded in the audit log (Batch 4).
 */
class UserActivationChanged
{
    use Dispatchable;

    public function __construct(
        public User $actor,
        public User $user,
        public bool $active,
    ) {}
}
