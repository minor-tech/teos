<?php

// app/Events/LoginFailed.php

namespace App\Events;

use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A sign-in was refused. Recorded in the audit log. Never carries the password.
 */
class LoginFailed
{
    use Dispatchable;

    public const WRONG_DETAILS = 'wrong_details';

    public const DEACTIVATED = 'deactivated';

    public const NOT_SET_UP = 'not_set_up';

    public const SCHOOL_SUSPENDED = 'school_suspended';

    /**
     * @param  User|null  $user  The account, when one matched the phone or email.
     * @param  string  $login  The phone (as +254…) or email (lowercase) that was typed.
     */
    public function __construct(
        public ?User $user,
        public string $login,
        public string $reason,
    ) {}
}
