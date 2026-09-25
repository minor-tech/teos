<?php

// app/Http/Controllers/Admin/ConsoleController.php

namespace App\Http\Controllers\Admin;

use App\Enums\ClaimStatus;
use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\SchoolClaim;
use App\Models\User;
use Illuminate\View\View;

/**
 * Super admin console home: what needs attention, and this week's numbers.
 * Full platform numbers arrive in Sprint 0.4 Batch 5.
 */
class ConsoleController extends Controller
{
    public function __invoke(): View
    {
        $weekAgo = now()->subDays(7);

        return view('admin.home', [
            'pendingClaims' => SchoolClaim::acrossSchools()->where('status', ClaimStatus::Pending->value)->count(),
            'newSchools' => School::query()
                ->where('created_at', '>=', $weekAgo)
                ->latest('id')
                ->limit(10)
                ->get(['id', 'name', 'county', 'created_at']),
            'newSchoolsCount' => School::query()->where('created_at', '>=', $weekAgo)->count(),
            'newTeachersCount' => User::query()->whereNotNull('school_id')->where('awaiting_approval', false)->where('created_at', '>=', $weekAgo)->count(),
        ]);
    }
}
