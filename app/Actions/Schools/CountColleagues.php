<?php

// app/Actions/Schools/CountColleagues.php

namespace App\Actions\Schools;

use App\Models\School;
use App\Models\User;

/**
 * How many active users a school has on TEOS, optionally not counting one user (usually "me").
 * Only a number is ever shown, never names.
 */
class CountColleagues
{
    public function handle(School $school, ?User $except = null): int
    {
        return $school->users()
            ->where('is_active', true)
            ->when($except !== null, fn ($query) => $query->whereKeyNot($except->getKey()))
            ->count();
    }
}
