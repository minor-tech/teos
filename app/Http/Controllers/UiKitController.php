<?php

// app/Http/Controllers/UiKitController.php

namespace App\Http\Controllers;

use App\Http\Responses\FormSaved;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Local-only UI kit: shows every standard component and lets the
 * safe-form retry pattern be tried with simulated outcomes.
 */
class UiKitController extends Controller
{
    /** @var list<string> */
    public const DEMO_OUTCOMES = ['success', 'slow', 'server_error', 'session_expired'];

    /** @var list<int> */
    public const ERROR_PAGES = [403, 404, 419, 429, 500, 503];

    public function index(): View
    {
        $outcomes = [];

        foreach (self::DEMO_OUTCOMES as $outcome) {
            $outcomes[$outcome] = __('ui_kit.demo.outcomes.'.$outcome);
        }

        return view('ui-kit.index', [
            'outcomes' => $outcomes,
            'errorPages' => self::ERROR_PAGES,
        ]);
    }

    public function demoSave(Request $request): FormSaved
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'outcome' => ['required', Rule::in(self::DEMO_OUTCOMES)],
        ]);

        match ($validated['outcome']) {
            'server_error' => abort(500),
            'session_expired' => abort(419),
            'slow' => sleep(3),
            default => null,
        };

        return new FormSaved(__('ui_kit.demo.saved', ['name' => $validated['name']]));
    }

    public function errorPage(int $code): View
    {
        abort_unless(in_array($code, self::ERROR_PAGES, true), 404);

        return view('errors.'.$code);
    }
}
