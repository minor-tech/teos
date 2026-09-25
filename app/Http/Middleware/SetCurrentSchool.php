<?php

// app/Http/Middleware/SetCurrentSchool.php

namespace App\Http\Middleware;

use App\Enums\SchoolStatus;
use App\Models\User;
use App\Support\CurrentSchool;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * School-owned data follows the signed-in user's school.
 *
 * "Own records only" in a teacher-mode school, a personal workspace, or for a teacher the school
 * admin hasn't confirmed yet. School admins and confirmed members of a claimed school see the whole
 * school. Users without a school (the super admin) see no school data unless code asks for acrossSchools().
 */
class SetCurrentSchool
{
    public function __construct(private CurrentSchool $currentSchool) {}

    public function handle(Request $request, Closure $next): Response
    {
        /** @var User|null $user */
        $user = $request->user();

        if ($user?->school_id !== null) {
            $school = $user->school;

            $ownOnly = $user->awaiting_approval
                || $school === null
                || $school->is_personal
                || $school->status !== SchoolStatus::Claimed;

            $this->currentSchool->set($user->school_id, $ownOnly ? $user->id : null);
        }

        return $next($request);
    }
}
