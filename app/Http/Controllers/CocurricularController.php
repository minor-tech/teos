<?php

// app/Http/Controllers/CocurricularController.php

namespace App\Http\Controllers;

use App\Actions\Records\ManageCocurricular;
use App\Http\Responses\FormSaved;
use App\Models\CocurricularActivity;
use App\Models\CocurricularMember;
use App\Models\User;
use App\Support\Attendance\ClassRoll;
use App\Support\Records\RecordAccess;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The co-curricular tracker: the school's activities; one activity's members (added from a class, with a role)
 * and achievements (with a level).
 */
class CocurricularController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless(RecordAccess::canUse($this->user($request)), 403);

        return view('records.cocurricular.index', [
            'activities' => CocurricularActivity::query()->withCount(['members', 'achievements'])->orderBy('name')->paginate((int) config('teos.pagination.per_page')),
        ]);
    }

    public function store(Request $request, ManageCocurricular $manage): FormSaved
    {
        $activity = $manage->createActivity($this->user($request), $request->only(['name', 'kind']));

        return new FormSaved(__('records.cocurricular.created'), route('cocurricular.show', $activity));
    }

    public function show(Request $request, CocurricularActivity $activity): View
    {
        $user = $this->user($request);
        abort_unless(RecordAccess::canUse($user), 403);

        $classes = RecordAccess::classes($user);
        $class = $classes->firstWhere('id', $request->integer('class')) ?? $classes->first();

        return view('records.cocurricular.show', [
            'activity' => $activity,
            'members' => CocurricularMember::query()->where('activity_id', $activity->id)->with('learner:id,first_name,middle_name,last_name,admission_number')->orderBy('role')->get(),
            'achievements' => $activity->achievements()->with('learner:id,first_name,middle_name,last_name')->orderByDesc('achieved_on')->get(),
            'classes' => $classes,
            'class' => $class,
            'classLearners' => $class ? ClassRoll::learners($class) : collect(),
        ]);
    }

    public function addMembers(Request $request, CocurricularActivity $activity, ManageCocurricular $manage): FormSaved
    {
        $added = $manage->addMembers($this->user($request), $activity, $request->only(['class_id', 'learner_ids', 'role']));

        return new FormSaved(trans_choice('records.cocurricular.members_added', $added, ['count' => $added]), route('cocurricular.show', $activity));
    }

    public function removeMember(Request $request, CocurricularMember $member, ManageCocurricular $manage): FormSaved
    {
        $activity = CocurricularActivity::query()->findOrFail($member->activity_id);
        $manage->removeMember($this->user($request), $member);

        return new FormSaved(__('records.cocurricular.member_removed'), route('cocurricular.show', $activity));
    }

    public function addAchievement(Request $request, CocurricularActivity $activity, ManageCocurricular $manage): FormSaved
    {
        $manage->addAchievement($this->user($request), $activity, $request->only(['learner_id', 'title', 'level', 'achieved_on']));

        return new FormSaved(__('records.cocurricular.achievement_added'), route('cocurricular.show', $activity));
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
