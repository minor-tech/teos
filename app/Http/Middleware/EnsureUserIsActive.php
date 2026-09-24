<?php

// app/Http/Middleware/EnsureUserIsActive.php

namespace App\Http\Middleware;

use App\Enums\SchoolStatus;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signs out, on their next request, a user who was deactivated, whose school was suspended,
 * or who breaks the school rule (no school but not super admin).
 */
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var User|null $user */
        $user = $request->user();

        if ($user === null) {
            return $next($request);
        }

        $message = match (true) {
            ! $user->is_active => __('auth.deactivated'),
            ! $user->hasValidSchool() => __('auth.not_set_up'),
            $user->school?->status === SchoolStatus::Suspended => __('auth.school_suspended'),
            default => null,
        };

        if ($message === null) {
            return $next($request);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            return response()->json(['message' => $message, 'redirect' => route('login')], 401);
        }

        return redirect()->route('login')->with('error', $message);
    }
}
