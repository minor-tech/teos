<?php

// app/Support/MoreMenu.php

namespace App\Support;

use App\Enums\Permission;
use App\Models\Learner;
use App\Models\LearningArea;
use App\Models\Scan;
use App\Models\SchoolClaim;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * The "More" page: everything that doesn't fit the bottom bar, grouped, showing only what this
 * user can open.
 */
final class MoreMenu
{
    /**
     * @return array<string, list<array{label: string, url: string}>> group title => links
     */
    public static function for(User $user): array
    {
        $gate = Gate::forUser($user);
        $can = fn (Permission $permission): bool => $user->checkPermissionTo($permission->value);
        $school = $user->school;

        $groups = [
            __('more.groups.classes') => array_values(array_filter([
                $gate->allows('viewAny', SchoolClass::class) ? ['label' => __('classes.nav'), 'url' => route('classes.index')] : null,
                $gate->allows('viewAny', SchoolClass::class) ? ['label' => __('assignments.nav'), 'url' => route('assignments.index')] : null,
                $gate->allows('viewAny', Learner::class) ? ['label' => __('learners.nav'), 'url' => route('learners.index')] : null,
                $gate->allows('viewAny', LearningArea::class) ? ['label' => __('curriculum.school_title'), 'url' => route('curriculum.index')] : null,
                $gate->allows('create', Scan::class) ? ['label' => __('scans.my_scans'), 'url' => route('scans.index')] : null,
                $can(Permission::AssessmentsManage) ? ['label' => __('assessments.settings.title'), 'url' => route('assessments.settings')] : null,
            ])),
            __('more.groups.day') => array_values(array_filter([
                $can(Permission::TimetableOwn) ? ['label' => __('timetable.title'), 'url' => route('timetable.today')] : null,
                $can(Permission::SchoolDayManage) ? ['label' => __('timetable.school_day.link'), 'url' => route('school-day.edit')] : null,
                ['label' => __('reminders.title'), 'url' => route('reminders.index')],
                ['label' => __('reminders.settings.title'), 'url' => route('reminders.settings')],
            ])),
            __('more.groups.school') => array_values(array_filter([
                $can(Permission::SchoolMembersApprove) ? ['label' => __('more.join_requests'), 'url' => route('school.join-requests')] : null,
                $school !== null && $gate->allows('create', [SchoolClaim::class, $school]) ? ['label' => __('schools.claim.invite_action'), 'url' => route('school.claim')] : null,
                $school?->is_personal ? ['label' => __('schools.workspace.join_action'), 'url' => route('school.join')] : null,
            ])),
            __('more.groups.account') => [
                ['label' => __('settings.title'), 'url' => route('settings')],
                ['label' => __('more.change_password'), 'url' => route('password.change')],
                ['label' => __('more.terms'), 'url' => route('legal.terms')],
                ['label' => __('more.privacy'), 'url' => route('legal.privacy')],
            ],
        ];

        return array_filter($groups, fn (array $links) => $links !== []);
    }
}
