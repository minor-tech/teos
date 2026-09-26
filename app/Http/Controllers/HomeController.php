<?php

// app/Http/Controllers/HomeController.php

namespace App\Http\Controllers;

use App\Actions\Schools\CountColleagues;
use App\Actions\Schools\RequestSchoolClaim;
use App\Actions\Today\RecordDailyStats;
use App\Enums\JoinRequestStatus;
use App\Enums\Permission;
use App\Models\SchoolClaim;
use App\Models\SchoolJoinRequest;
use App\Models\SupportSession;
use App\Models\User;
use App\Support\SetupChecklist;
use App\Support\Timetable\MyTimetable;
use App\Support\Today\TodayList;
use App\Support\Today\TodayStats;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(Request $request, CountColleagues $countColleagues, RecordDailyStats $recordDailyStats): View|RedirectResponse
    {
        /** @var User|null $user */
        $user = $request->user();

        if ($user === null) {
            return view('public.home');
        }

        if ($user->isSuperAdmin()) {
            return redirect()->route('admin.home');
        }

        $school = $user->school;
        $stats = $user->school_id !== null && $user->checkPermissionTo(Permission::AttendanceMark->value) ? TodayStats::for($user) : null;

        return view('home', [
            'school' => $school,
            'colleagues' => $school && ! $school->is_personal ? $countColleagues->handle($school, except: $user) : 0,
            'pendingClaim' => RequestSchoolClaim::pendingFor($user),
            'decidedClaim' => RequestSchoolClaim::recentDecisionFor($user),
            'supportVisit' => SupportSession::query()
                ->where('user_id', $user->id)
                ->where('started_at', '>=', now()->subDays(7))
                ->latest('started_at')
                ->first(['id', 'started_at']),
            'pendingJoinRequests' => $user->checkPermissionTo(Permission::SchoolMembersApprove->value)
                ? SchoolJoinRequest::query()->where('status', JoinRequestStatus::Pending->value)->count()
                : 0,
            'recentlyApproved' => ($latest = SchoolJoinRequest::latestFor($user)) !== null
                && $latest->status === JoinRequestStatus::Approved
                && $latest->decided_at?->gte(now()->subDays(7)),
            'recentlyRemoved' => $latest !== null
                && $latest->status === JoinRequestStatus::Declined
                && $latest->decided_at?->gte(now()->subDays(7))
                ? $latest
                : null,
            'unconfirmed' => $user->awaiting_approval,
            'personal' => (bool) $school?->is_personal,
            'canClaim' => $school !== null && Gate::forUser($user)->allows('create', [SchoolClaim::class, $school]),
            'setupSteps' => SetupChecklist::for($user),
            'today' => $user->checkPermissionTo(Permission::TimetableOwn->value) ? MyTimetable::today($user) : null,
            'pending' => TodayList::pending($user),
            'stats' => $stats,
            'history' => $stats !== null ? $recordDailyStats->handle($user, $stats) : null,
        ]);
    }
}
