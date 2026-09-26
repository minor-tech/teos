<?php

// app/Http/Controllers/Admin/ConsoleController.php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\PlatformNumbers;
use App\Actions\Admin\PlatformTrends;
use App\Http\Controllers\Controller;
use App\Models\School;
use Illuminate\View\View;

/**
 * Super admin console home: what needs attention, and the platform numbers.
 */
class ConsoleController extends Controller
{
    public function __invoke(PlatformNumbers $platformNumbers, PlatformTrends $trends): View
    {
        $numbers = $platformNumbers->handle();

        return view('admin.home', [
            'numbers' => $numbers,
            'pendingClaims' => $numbers['pending_claims'],
            'trends' => $trends->handle(),
            'newSchools' => School::query()
                ->where('is_personal', false)
                ->where('created_at', '>=', now()->subDays(7))
                ->latest('id')
                ->limit(10)
                ->get(['id', 'name', 'county', 'created_at']),
        ]);
    }
}
