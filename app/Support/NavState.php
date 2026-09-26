<?php

// app/Support/NavState.php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;

/**
 * Which sidebar groups this user has opened, and whether the sidebar is shrunk to an icon rail.
 * A plain cookie written by the browser ("<user id>:<flags>", unencrypted, see bootstrap/app.php),
 * read here so the sidebar is drawn right from the first paint. The user id keeps teachers who share
 * one computer from getting each other's choices.
 */
final class NavState
{
    public const COOKIE = 'teos_nav';

    public const RAIL = 'rail';

    /**
     * @return list<string>
     */
    public static function flags(User $user, ?Request $request = null): array
    {
        $value = (string) ($request ?? request())->cookie(self::COOKIE, '');

        if (! str_contains($value, ':')) {
            return [];
        }

        [$owner, $flags] = explode(':', $value, 2);

        return (int) $owner === $user->id ? array_values(array_filter(explode(',', $flags))) : [];
    }

    public static function isOpen(User $user, string $group): bool
    {
        return in_array($group, self::flags($user), true);
    }

    public static function isRail(User $user): bool
    {
        return in_array(self::RAIL, self::flags($user), true);
    }
}
