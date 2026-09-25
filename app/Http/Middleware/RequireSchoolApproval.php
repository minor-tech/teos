<?php

// app/Http/Middleware/RequireSchoolApproval.php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A teacher waiting for a school admin's approval (or declined) only reaches the waiting screen,
 * choosing another school, the terms pages and signing out. No school data.
 */
class RequireSchoolApproval
{
    /** @var list<string> */
    private const ALLOWED_ROUTES = ['school.waiting', 'school.choose', 'school.choose.store', 'logout', 'legal.terms', 'legal.privacy', 'legal.accept', 'legal.accept.store'];

    public function handle(Request $request, Closure $next): Response
    {
        /** @var User|null $user */
        $user = $request->user();

        if ($user === null || ! $user->awaiting_approval || $request->routeIs(...self::ALLOWED_ROUTES)) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => __('schools.join.waiting_short'),
                'redirect' => route('school.waiting'),
            ], 403);
        }

        return redirect()->route('school.waiting');
    }
}
