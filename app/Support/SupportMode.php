<?php

// app/Support/SupportMode.php

namespace App\Support;

use App\Models\SupportSession;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

/**
 * The one place that knows about support mode (the super admin signed in as someone else).
 * The session holds the super admin's id and the support session id.
 */
final class SupportMode
{
    public const MINUTES = 60;

    private const ADMIN_KEY = 'support.admin_id';

    private const SESSION_KEY = 'support.session_id';

    /** True while the sign-in is switched, so it isn't recorded as a normal sign-in. */
    private static bool $switching = false;

    public static function active(): bool
    {
        return app()->bound('session.store')
            && request()->hasSession()
            && request()->session()->has(self::ADMIN_KEY);
    }

    public static function adminId(): ?int
    {
        return self::active() ? (int) request()->session()->get(self::ADMIN_KEY) : null;
    }

    public static function current(): ?SupportSession
    {
        return self::active() ? SupportSession::query()->with('user.school')->find(request()->session()->get(self::SESSION_KEY)) : null;
    }

    public static function isSwitching(): bool
    {
        return self::$switching;
    }

    public static function hasExpired(SupportSession $session): bool
    {
        return $session->started_at->addMinutes(self::MINUTES)->isPast();
    }

    /**
     * Sign in as the target. The password-hash check (AuthenticateSession) stores the target's
     * hash at the end of this request, so the switched session stays valid.
     */
    public static function enter(SupportSession $session, User $target): void
    {
        request()->session()->put(self::ADMIN_KEY, $session->super_admin_id);
        request()->session()->put(self::SESSION_KEY, $session->id);

        self::switchTo($target);
    }

    /**
     * Back to the super admin.
     */
    public static function leave(User $superAdmin): void
    {
        request()->session()->forget([self::ADMIN_KEY, self::SESSION_KEY]);

        self::switchTo($superAdmin);
    }

    private static function switchTo(User $user): void
    {
        self::$switching = true;

        try {
            Auth::guard('web')->login($user);
            request()->session()->put('password_hash_web', $user->getAuthPassword());
        } finally {
            self::$switching = false;
        }
    }
}
