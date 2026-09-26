<?php

// app/Support/Appearance.php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * How TEOS looks on this device: light/dark theme and the optional 3D touches.
 * Stored in plain (unencrypted, see bootstrap/app.php) cookies written by the browser from Settings,
 * so the right theme is on the page from the first paint and nothing is saved in the database.
 */
class Appearance
{
    public const THEME_COOKIE = 'teos_theme';

    public const EFFECTS_COOKIE = 'teos_3d';

    /** @var list<string> */
    public const THEMES = ['light', 'dark'];

    /**
     * 'dark' when the teacher chose it in Settings; null means the default light theme.
     * The phone's own dark setting is not followed (Kelvoh, Phase D).
     */
    public static function forcedTheme(?Request $request = null): ?string
    {
        return ($request ?? request())->cookie(self::THEME_COOKIE) === 'dark' ? 'dark' : null;
    }

    public static function theme(?Request $request = null): string
    {
        return self::forcedTheme($request) ?? 'light';
    }

    /**
     * The small 3D touches (landing hero, Today week visual). On unless the teacher turned them off;
     * the browser still falls back to a flat picture on slow connections or with reduced motion.
     */
    public static function effectsEnabled(?Request $request = null): bool
    {
        return ($request ?? request())->cookie(self::EFFECTS_COOKIE) !== 'off';
    }
}
