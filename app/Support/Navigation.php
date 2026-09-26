<?php

// app/Support/Navigation.php

namespace App\Support;

use App\Enums\ClaimStatus;
use App\Enums\Permission;
use App\Models\ContactMessage;
use App\Models\Learner;
use App\Models\LearningArea;
use App\Models\Scan;
use App\Models\SchoolClaim;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;

/**
 * The one menu of the app, showing only what this user can open. The same list draws the desktop
 * sidebar (every group), the phone bottom bar (the items marked primary) and the phone "More" sheet
 * and page (everything else), so nothing is listed twice.
 *
 * @phpstan-type Item array{label: string, url: string, icon: string, active: list<string>, primary: bool, count: int}
 */
final class Navigation
{
    /** Icons that have a filled weight in the sprite (scripts/build-icons.mjs), shown for the active item. */
    public const FILLED = ['today', 'attendance', 'assessments', 'planner', 'more', 'timetable', 'learners', 'classes', 'assignments', 'curriculum', 'scan', 'sba', 'progress', 'target', 'clock', 'teacher', 'claims', 'school', 'reminders', 'settings', 'calendar', 'chart-bar', 'messages', 'bell'];

    /**
     * @return array<string, list<Item>> group title => items
     */
    public static function for(User $user): array
    {
        return once(fn () => $user->isSuperAdmin() ? self::console() : self::teacher($user));
    }

    /**
     * The menu item for the page being shown (its label is the top bar title), if any.
     *
     * @return Item|null
     */
    public static function current(User $user): ?array
    {
        foreach (self::for($user) as $items) {
            foreach ($items as $item) {
                if (request()->routeIs($item['active'])) {
                    return $item;
                }
            }
        }

        return null;
    }

    /**
     * The phone bottom bar: at most four primary items (the fifth slot is "More").
     *
     * @return list<Item>
     */
    public static function primary(User $user): array
    {
        $items = array_merge(...array_values(self::for($user)));

        return array_slice(array_values(array_filter($items, fn (array $item) => $item['primary'])), 0, 4);
    }

    /**
     * Everything that isn't in the bottom bar, grouped (the "More" sheet and page).
     *
     * @return array<string, list<Item>>
     */
    public static function secondary(User $user): array
    {
        $primary = array_column(self::primary($user), 'url');
        $groups = [];

        foreach (self::for($user) as $title => $items) {
            $rest = array_values(array_filter($items, fn (array $item) => ! in_array($item['url'], $primary, true)));

            if ($rest !== []) {
                $groups[$title] = $rest;
            }
        }

        return $groups;
    }

    /**
     * @param  list<string>  $active
     * @return Item
     */
    private static function item(string $label, string $route, string $icon, array $active = [], bool $primary = false, int $count = 0): array
    {
        return ['label' => $label, 'url' => route($route), 'icon' => $icon, 'active' => $active ?: [$route], 'primary' => $primary, 'count' => $count];
    }

    /**
     * @return array<string, list<Item>>
     */
    private static function teacher(User $user): array
    {
        $gate = Gate::forUser($user);
        $can = fn (Permission $permission): bool => $user->checkPermissionTo($permission->value);
        $school = $user->school;
        $teaches = $can(Permission::ClassesManageOwn) || $can(Permission::ClassesManage);
        $assesses = $can(Permission::AssessmentsManage);

        $groups = [
            __('nav.groups.menu') => [
                self::item(__('nav.today'), 'home', 'today', ['home'], primary: true),
                $can(Permission::AttendanceMark) ? self::item(__('attendance.nav'), 'attendance.index', 'attendance', ['attendance.*'], primary: true) : null,
                $assesses ? self::item(__('assessments.title'), 'assessments.index', 'assessments', ['assessments.index', 'assessments.create', 'assessments.show', 'assessments.edit', 'assessments.fill', 'assessments.results'], primary: true) : null,
                $can(Permission::PlannerOwn) ? self::item(__('planner.nav'), 'planner.index', 'planner', ['planner.*'], primary: true) : null,
                $can(Permission::TimetableOwn) ? self::item(__('timetable.nav'), 'timetable.today', 'timetable', ['timetable.*']) : null,
            ],
            __('nav.groups.classes') => [
                $gate->allows('viewAny', Learner::class) ? self::item(__('learners.nav'), 'learners.index', 'learners', ['learners.*'], primary: ! $assesses) : null,
                $teaches && $gate->allows('viewAny', SchoolClass::class) ? self::item(__('classes.nav'), 'classes.index', 'classes', ['classes.*']) : null,
                $teaches && $gate->allows('viewAny', SchoolClass::class) ? self::item(__('assignments.nav'), 'assignments.index', 'assignments', ['assignments.*']) : null,
                $gate->allows('viewAny', LearningArea::class) ? self::item(__('curriculum.nav'), 'curriculum.index', 'curriculum', ['curriculum.*']) : null,
                $gate->allows('create', Scan::class) ? self::item(__('nav.scans'), 'scans.index', 'scan', ['scans.*']) : null,
            ],
            __('nav.groups.marks') => $assesses ? [
                self::item(__('nav.sba'), 'sba.index', 'sba', ['sba.*']),
                self::item(__('nav.progress'), 'progress.index', 'progress', ['progress.*']),
                self::item(__('nav.levels'), 'assessments.settings', 'target', ['assessments.settings']),
            ] : [],
            __('nav.groups.school') => [
                $can(Permission::SchoolDayManage) ? self::item(__('nav.school_day'), 'school-day.edit', 'clock', ['school-day.*']) : null,
                $can(Permission::SchoolMembersApprove) ? self::item(__('nav.join_requests'), 'school.join-requests', 'teacher', ['school.join-requests']) : null,
                $school !== null && $gate->allows('create', [SchoolClaim::class, $school]) ? self::item(__('nav.claim'), 'school.claim', 'claims', ['school.claim']) : null,
                $school?->is_personal ? self::item(__('nav.join_school'), 'school.join', 'school', ['school.join']) : null,
            ],
            __('nav.groups.account') => [
                self::item(__('nav.reminders'), 'reminders.index', 'reminders', ['reminders.index']),
                self::item(__('nav.settings'), 'settings', 'settings', ['settings', 'reminders.settings', 'password.change']),
            ],
        ];

        return array_filter(array_map(fn (array $items) => array_values(array_filter($items)), $groups));
    }

    /**
     * Unread contact messages (0 until the contact_messages migration has been run).
     */
    private static function unreadMessages(): int
    {
        return Schema::hasTable((new ContactMessage)->getTable()) ? ContactMessage::query()->whereNull('read_at')->count() : 0;
    }

    /**
     * @return array<string, list<Item>>
     */
    private static function console(): array
    {
        return [
            __('nav.groups.console') => [
                self::item(__('admin.nav.home'), 'admin.home', 'today', ['admin.home'], primary: true),
                self::item(__('admin.nav.schools'), 'admin.schools.index', 'school', ['admin.schools.*'], primary: true),
                self::item(__('admin.nav.claims'), 'admin.claims.index', 'claims', ['admin.claims.*'], primary: true, count: SchoolClaim::acrossSchools()->where('status', ClaimStatus::Pending->value)->count()),
                self::item(__('nav.messages'), 'admin.messages.index', 'messages', ['admin.messages.*'], count: self::unreadMessages()),
            ],
            __('nav.groups.platform') => [
                self::item(__('calendar.nav'), 'admin.calendar.index', 'calendar', ['admin.calendar.*'], primary: true),
                self::item(__('nav.sba_deadlines'), 'admin.sba-deadlines.index', 'sba', ['admin.sba-deadlines.*']),
                self::item(__('curriculum.nav'), 'admin.curriculum.index', 'curriculum', ['admin.curriculum.*']),
                self::item(__('nav.scan_accuracy'), 'admin.scan-accuracy', 'chart-bar', ['admin.scan-accuracy']),
                self::item(__('nav.settings'), 'settings', 'settings', ['settings']),
            ],
        ];
    }
}
