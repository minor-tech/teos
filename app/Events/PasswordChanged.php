<?php

// app/Events/PasswordChanged.php

namespace App\Events;

use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Fired after a user changes their password. Recorded in the audit log (Batch 4).
 */
class PasswordChanged
{
    use Dispatchable;

    public function __construct(public User $user) {}
}
