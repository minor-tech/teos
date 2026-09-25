<?php

// app/Http/Middleware/RequirePasswordChange.php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\SupportMode;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * While a user must change their password, every page except changing it
 * and signing out sends them to the change-password screen.
 */
class RequirePasswordChange
{
    /** @var list<string> */
    private const ALLOWED_ROUTES = ['password.change', 'password.change.update', 'logout', 'legal.terms', 'legal.privacy'];

    public function handle(Request $request, Closure $next): Response
    {
        /** @var User|null $user */
        $user = $request->user();

        // In support mode the super admin sees the app as the user does; the change is the user's to make.
        if ($user === null || ! $user->must_change_password || SupportMode::active() || $request->routeIs(...self::ALLOWED_ROUTES)) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => __('auth.must_change_password'),
                'redirect' => route('password.change'),
            ], 403);
        }

        return redirect()->route('password.change');
    }
}
