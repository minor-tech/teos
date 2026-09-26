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
    public const THEMES = ['system', 'light', 'dark'];

    /**
     * 'light' or 'dark' when the teacher chose one; null means "follow the phone".
     */
    public static function forcedTheme(?Request $request = null): ?string
    {
        $theme = ($request ?? request())->cookie(self::THEME_COOKIE);

        return in_array($theme, ['light', 'dark'], true) ? $theme : null;
    }

    public static function theme(?Request $request = null): string
    {
        return self::forcedTheme($request) ?? 'system';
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
