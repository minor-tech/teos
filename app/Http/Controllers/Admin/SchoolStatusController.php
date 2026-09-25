<?php

// app/Http/Controllers/Admin/SchoolStatusController.php

namespace App\Http\Controllers\Admin;

use App\Actions\Schools\ChangeSchoolPlan;
use App\Actions\Schools\ChangeSchoolStatus;
use App\Enums\SchoolPlan;
use App\Http\Controllers\Controller;
use App\Http\Responses\FormSaved;
use App\Models\School;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Suspend, unsuspend and change plan. The actions check the permissions and write the audit log.
 */
class SchoolStatusController extends Controller
{
    public function confirmSuspend(School $school): View
    {
        return view('admin.schools.suspend', [
            'school' => $school,
            'teachers' => $school->users()->where('is_active', true)->count(),
        ]);
    }

    public function suspend(Request $request, School $school, ChangeSchoolStatus $changeStatus): FormSaved
    {
        $request->validate(['reason' => ['required', 'string', 'max:500']], ['reason.required' => __('admin.schools.reason_required')]);

        $changeStatus->suspend($this->actor($request), $school, $request->string('reason')->toString());

        return new FormSaved(__('admin.schools.suspended', ['school' => $school->name]), route('admin.schools.show', $school));
    }

    public function unsuspend(Request $request, School $school, ChangeSchoolStatus $changeStatus): FormSaved
    {
        $changeStatus->unsuspend($this->actor($request), $school);

        return new FormSaved(__('admin.schools.unsuspended', ['school' => $school->name]), route('admin.schools.show', $school));
    }

    public function plan(Request $request, School $school, ChangeSchoolPlan $changePlan): FormSaved
    {
        $request->validate(['plan' => ['required', Rule::enum(SchoolPlan::class)]]);

        $changePlan->handle($this->actor($request), $school, SchoolPlan::from($request->string('plan')->toString()));

        return new FormSaved(__('admin.schools.plan_changed'), route('admin.schools.show', $school));
    }

    private function actor(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
