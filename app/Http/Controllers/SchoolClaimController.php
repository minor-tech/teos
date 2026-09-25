<?php

// app/Http/Controllers/SchoolClaimController.php

namespace App\Http\Controllers;

use App\Actions\Schools\CancelSchoolClaim;
use App\Actions\Schools\RequestSchoolClaim;
use App\Enums\ClaimPosition;
use App\Http\Responses\FormSaved;
use App\Models\SchoolClaim;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SchoolClaimController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (RequestSchoolClaim::pendingFor($user) !== null) {
            return redirect()->route('home')->with('info', __('schools.claim.already_pending'));
        }

        Gate::authorize('create', [SchoolClaim::class, $user->school]);

        return view('schools.claim', [
            'school' => $user->school,
            'positions' => collect(ClaimPosition::cases())->mapWithKeys(fn (ClaimPosition $position) => [$position->value => $position->label()])->all(),
        ]);
    }

    public function store(Request $request, RequestSchoolClaim $requestClaim): FormSaved
    {
        /** @var User $user */
        $user = $request->user();

        $requestClaim->handle($user, $request->only(['position', 'note']));

        return new FormSaved(__('schools.claim.sent'), route('home'));
    }

    public function cancel(Request $request, SchoolClaim $claim, CancelSchoolClaim $cancelClaim): FormSaved
    {
        /** @var User $user */
        $user = $request->user();

        $cancelClaim->handle($user, $claim);

        return new FormSaved(__('schools.claim.cancelled'), route('home'));
    }
}
