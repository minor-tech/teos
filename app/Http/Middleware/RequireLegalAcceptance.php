<?php

// app/Http/Middleware/RequireLegalAcceptance.php

namespace App\Http\Middleware;

use App\Actions\Legal\RecordAcceptance;
use App\Models\User;
use App\Support\SupportMode;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A signed-in user who hasn't accepted the current terms and privacy notice is sent to accept them.
 * The super admin is not asked. Signing out and reading the documents stay possible.
 */
class RequireLegalAcceptance
{
    /** @var list<string> */
    private const ALLOWED_ROUTES = ['legal.accept', 'legal.accept.store', 'legal.terms', 'legal.privacy', 'logout'];

    public function handle(Request $request, Closure $next): Response
    {
        /** @var User|null $user */
        $user = $request->user();

        if ($user === null
            || $request->routeIs(...self::ALLOWED_ROUTES)
            || $user->isSuperAdmin()
            || SupportMode::active()
            || RecordAcceptance::hasAcceptedCurrent($user)) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => __('legal.accept_required'),
                'redirect' => route('legal.accept'),
            ], 403);
        }

        return redirect()->route('legal.accept');
    }
}
