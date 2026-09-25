<?php

// app/Http/Controllers/SchoolMembershipController.php

namespace App\Http\Controllers;

use App\Actions\Schools\ApproveJoinRequest;
use App\Actions\Schools\DeclineJoinRequest;
use App\Actions\Schools\JoinRealSchool;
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
 * School membership: a workspace teacher joining their real school, and the school admin
 * confirming or removing new teachers.
 */
class SchoolMembershipController extends Controller
{
    public function join(Request $request, SearchSchools $searchSchools): View|RedirectResponse
    {
        if (! JoinRealSchool::canJoin($this->user($request))) {
            return redirect()->route('home');
        }

        $county = $request->string('county')->toString();
        $term = $request->string('q')->toString();
        $selected = $request->integer('school') > 0
            ? School::query()
                ->whereKey($request->integer('school'))
                ->where('is_personal', false)
                ->where('status', '!=', SchoolStatus::Suspended->value)
                ->first()
            : null;

        return view('schools.join', [
            'counties' => config('teos.counties'),
            'county' => $county,
            'term' => $term,
            'results' => $searchSchools->handle($county, $term),
            'searched' => $county !== '' && mb_strlen(trim($term)) >= 2,
            'selected' => $selected,
        ]);
    }

    public function storeJoin(Request $request, JoinRealSchool $joinSchool): FormSaved
    {
        $request->validate(['school_id' => ['required', 'integer']]);

        $user = $joinSchool->handle($this->user($request), $request->integer('school_id'));

        return new FormSaved(
            $user->awaiting_approval
                ? __('schools.join.joined_unconfirmed', ['school' => $user->school?->name])
                : __('schools.join.joined', ['school' => $user->school?->name]),
            route('home'),
        );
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
