<?php

// app/Http/Middleware/SetCurrentSchool.php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\CurrentSchool;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * School-owned data follows the signed-in user's school.
 * Users without a school (the super admin) see no school data unless code asks for acrossSchools().
 */
class SetCurrentSchool
{
    public function __construct(private CurrentSchool $currentSchool) {}

    public function handle(Request $request, Closure $next): Response
    {
        /** @var User|null $user */
        $user = $request->user();

        // A teacher waiting for approval gets no school data.
        if ($user?->school_id !== null && ! $user->awaiting_approval) {
            $this->currentSchool->set($user->school_id);
        }

        return $next($request);
    }
}
