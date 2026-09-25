<?php

// app/Http/Controllers/HomeController.php

namespace App\Http\Controllers;

use App\Actions\Schools\CountColleagues;
use App\Actions\Schools\RequestSchoolClaim;
use App\Models\SchoolClaim;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(Request $request, CountColleagues $countColleagues): View|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->isSuperAdmin()) {
            return redirect()->route('admin.home');
        }

        $school = $user->school;

        return view('home', [
            'school' => $school,
            'colleagues' => $school ? $countColleagues->handle($school, except: $user) : 0,
            'pendingClaim' => RequestSchoolClaim::pendingFor($user),
            'decidedClaim' => RequestSchoolClaim::recentDecisionFor($user),
            'canClaim' => $school !== null && Gate::forUser($user)->allows('create', [SchoolClaim::class, $school]),
        ]);
    }
}
