<?php

// app/Http/Controllers/SettingsController.php

namespace App\Http\Controllers;

use App\Support\Appearance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\View\View;

/**
 * Settings: how TEOS looks on this device, plus links to the account settings that live elsewhere.
 * With JavaScript the choices are saved by the browser straight away (resources/js/shared/theme.js);
 * without it, the form sends them here as query values and they are stored as the same cookies.
 */
class SettingsController extends Controller
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        if ($request->hasAny(['theme', 'effects'])) {
            if (in_array($request->query('theme'), Appearance::THEMES, true)) {
                Cookie::queue(Appearance::THEME_COOKIE, (string) $request->query('theme'), 60 * 24 * 365, httpOnly: false);
            }

            if (in_array($request->query('effects'), ['on', 'off'], true)) {
                Cookie::queue(Appearance::EFFECTS_COOKIE, (string) $request->query('effects'), 60 * 24 * 365, httpOnly: false);
            }

            return redirect()->route('settings');
        }

        return view('settings.index', [
            'theme' => Appearance::theme($request),
            'effects' => Appearance::effectsEnabled($request),
        ]);
    }
}
