<?php

// app/Http/Controllers/SchoolMembershipController.php

namespace App\Http\Controllers;

use App\Actions\Schools\ApproveJoinRequest;
use App\Actions\Schools\ChooseAnotherSchool;
use App\Actions\Schools\DeclineJoinRequest;
use App\Actions\Schools\SearchSchools;
use App\Enums\JoinRequestStatus;
use App\Enums\SchoolStatus;
use App\Http\Responses\FormSaved;
use App\Models\School;
use App\Models\SchoolJoinRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Joining a claimed school: the waiting teacher's side and the school admin's side.
 */
class SchoolMembershipController extends Controller
{
    public function waiting(Request $request): View|RedirectResponse
    {
        $user = $this->user($request);

        if (! $user->awaiting_approval) {
            return redirect()->route('home');
        }

        return view('schools.waiting', ['joinRequest' => SchoolJoinRequest::latestFor($user)]);
    }

    public function choose(Request $request, SearchSchools $searchSchools): View|RedirectResponse
    {
        $user = $this->user($request);

        if (! ChooseAnotherSchool::canChoose($user)) {
            return redirect()->route('school.waiting');
        }

        $county = $request->string('county')->toString();
        $term = $request->string('q')->toString();
        $selected = $request->integer('school') > 0
            ? School::query()->whereKey($request->integer('school'))->where('status', '!=', SchoolStatus::Suspended->value)->first()
            : null;

        return view('schools.choose', [
            'counties' => config('teos.counties'),
            'county' => $county,
            'term' => $term,
            'results' => $searchSchools->handle($county, $term),
            'searched' => $county !== '' && mb_strlen(trim($term)) >= 2,
            'selected' => $selected,
        ]);
    }

    public function storeChoice(Request $request, ChooseAnotherSchool $chooseSchool): FormSaved
    {
        $request->validate(['school_id' => ['required', 'integer']]);

        $user = $chooseSchool->handle($this->user($request), $request->integer('school_id'));

        return $user->awaiting_approval
            ? new FormSaved(__('schools.join.requested'), route('school.waiting'))
            : new FormSaved(__('schools.join.joined', ['school' => $user->school?->name]), route('home'));
    }

    public function requests(Request $request): View
    {
        // School-filtered: only this school admin's own school.
        return view('schools.join-requests', [
            'joinRequests' => SchoolJoinRequest::query()
                ->with('user:id,name,phone,tsc_number')
                ->where('status', JoinRequestStatus::Pending->value)
                ->oldest('id')
                ->paginate((int) config('teos.pagination.per_page')),
        ]);
    }

    public function approve(Request $request, int $joinRequestId, ApproveJoinRequest $approve): FormSaved
    {
        $joinRequest = SchoolJoinRequest::query()->findOrFail($joinRequestId);
        $approve->handle($this->user($request), $joinRequest);

        return new FormSaved(__('schools.join.approved', ['name' => $joinRequest->user->name]), route('school.join-requests'));
    }

    public function decline(Request $request, int $joinRequestId, DeclineJoinRequest $decline): FormSaved
    {
        $request->validate(['reason' => ['required', 'string', 'max:500']], ['reason.required' => __('schools.join.reason_required')]);

        $joinRequest = SchoolJoinRequest::query()->findOrFail($joinRequestId);
        $decline->handle($this->user($request), $joinRequest, $request->string('reason')->toString());

        return new FormSaved(__('schools.join.declined'), route('school.join-requests'));
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
