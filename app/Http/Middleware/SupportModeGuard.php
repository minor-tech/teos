<?php

// app/Http/Middleware/SupportModeGuard.php

namespace App\Http\Middleware;

use App\Actions\Admin\EndSupportSession;
use App\Models\SupportSession;
use App\Support\SupportMode;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * In support mode: ends the session after 60 minutes, turns "sign out" into "exit support",
 * and blocks actions that only the user themselves may take.
 */
class SupportModeGuard
{
    /** @var list<string> Only the user may do these. */
    private const BLOCKED_ROUTES = [
        'password.change',
        'password.change.update',
        'legal.accept.store',
        'school.claim',
        'school.claim.store',
        'school.claim.cancel',
    ];

    public function __construct(private EndSupportSession $endSupport) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! SupportMode::active()) {
            return $next($request);
        }

        $session = SupportMode::current();

        if ($session === null || SupportMode::hasExpired($session)) {
            $this->endSupport->handle(SupportSession::ENDED_BY_TIMEOUT);

            return $this->backToConsole($request, __('admin.support.timed_out'));
        }

        if ($request->routeIs('logout')) {
            $this->endSupport->handle(SupportSession::ENDED_BY_SIGN_OUT);

            return $this->backToConsole($request, __('admin.support.ended'));
        }

        if ($request->routeIs(...self::BLOCKED_ROUTES)) {
            abort(403, __('admin.support.blocked'));
        }

        return $next($request);
    }

    private function backToConsole(Request $request, string $message): Response
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message, 'redirect' => route('admin.home')], 401);
        }

        return redirect()->route('admin.home')->with('info', $message);
    }
}
