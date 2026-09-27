<?php

// app/Support/Navigation.php

namespace App\Support;

use App\Enums\ClaimStatus;
use App\Enums\Permission;
use App\Enums\ScanStatus;
use App\Models\ContactMessage;
use App\Models\Learner;
use App\Models\LearningArea;
use App\Models\Scan;
use App\Models\SchoolClaim;
use App\Models\SchoolClass;
use App\Models\User;
use App\Support\Knec\KnecLibrary;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;

/**
 * The one menu of the app, showing only what this user can open. The same sections draw the desktop
 * sidebar (and the tablet icon rail), the phone bottom bar (the items marked primary) and the phone
 * "More" sheet and page (everything else), so nothing is listed twice.
 *
 * Sections: the main list (no label), then "School setup" and, for school admins and the super admin,
 * "Admin" — both collapsible, closed unless opened or unless the page shown is inside them. Settings is
 * pinned at the bottom of the sidebar. Scans and reminders live in the top bar.
 *
 * @phpstan-type Item array{label: string, url: string, icon: string, active: list<string>, primary: bool, count: int, children: list<array{label: string, url: string, icon: string, active: list<string>, primary: bool, count: int, children: list<mixed>}>}
 * @phpstan-type Section array{key: string, title: string|null, collapsible: bool, items: list<Item>}
 */
final class Navigation
{
    /** Icons that have a filled weight in the sprite (scripts/build-icons.mjs), shown for the active item. */
    public const FILLED = ['today', 'attendance', 'assessments', 'planner', 'more', 'timetable', 'learners', 'classes', 'assignments', 'curriculum', 'scan', 'sba', 'progress', 'target', 'clock', 'teacher', 'claims', 'school', 'reminders', 'settings', 'calendar', 'chart-bar', 'messages', 'bell', 'documents', 'lesson-notes'];

    /**
     * @return list<Section>
     */
    public static function sections(User $user): array
    {
        return once(fn () => $user->isSuperAdmin() ? self::console() : self::teacher($user));
    }

    /**
     * Settings, pinned at the bottom of the sidebar.
     *
     * @return Item
     */
    public static function settings(): array
    {
        return self::item(__('nav.settings'), 'settings', 'settings', ['settings', 'reminders.settings', 'password.change']);
    }

    /**
     * The menu item for the page being shown (its label is the top bar title), if any. A sub-item wins
     * over its parent.
     *
     * @return Item|null
     */
    public static function current(User $user): ?array
    {
        foreach (self::sections($user) as $section) {
            foreach ($section['items'] as $item) {
                foreach ($item['children'] as $child) {
                    // The first sub-item is the section's own page ("All assessments"): the title stays the section's.
                    if (self::isActive($child)) {
                        return $child['url'] === $item['url'] ? $item : $child;
                    }
                }

                if (self::isActive($item)) {
                    return $item;
                }
            }
        }

        $settings = self::settings();

        return self::isActive($settings) ? $settings : null;
    }

    /**
     * @param  array{active: list<string>}  $item
     */
    public static function isActive(array $item): bool
    {
        return request()->routeIs($item['active']);
    }

    /**
     * Whether the page shown is inside this section (it then opens by itself).
     *
     * @param  Section  $section
     */
    public static function containsCurrent(array $section): bool
    {
        foreach ($section['items'] as $item) {
            if (self::isActive($item)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The phone bottom bar: at most four primary items (the fifth slot is "More").
     *
     * @return list<Item>
     */
    public static function primary(User $user): array
    {
        $items = array_merge(...array_map(fn (array $section) => $section['items'], self::sections($user)));

        return array_slice(array_values(array_filter($items, fn (array $item) => $item['primary'])), 0, 4);
    }

    /**
     * Everything that isn't in the bottom bar, in the sidebar's sections (the "More" sheet and page).
     *
     * @return list<Section>
     */
    public static function secondary(User $user): array
    {
        $primary = array_column(self::primary($user), 'url');
        $sections = [];

        foreach (self::sections($user) as $section) {
            $rest = [];

            foreach ($section['items'] as $item) {
                if (! in_array($item['url'], $primary, true)) {
                    $rest[] = $item;

                    continue;
                }

                // A bottom-bar place's other sub-pages (e.g. SBA tracker, Progress) still need a way in.
                foreach ($item['children'] as $child) {
                    if ($child['url'] !== $item['url']) {
                        $rest[] = $child;
                    }
                }
            }

            $section['items'] = $rest;

            if ($section['items'] !== []) {
                $sections[] = $section;
            }
        }

        return $sections;
    }

    /**
     * Scans ready for this teacher to check (the badge on the top bar's scan button).
     */
    public static function scansWaiting(User $user): int
    {
        return Scan::acrossSchools()->where('user_id', $user->id)->where('status', ScanStatus::Ready->value)->count();
    }

    /**
     * @param  list<string>  $active
     * @param  list<Item>  $children
     * @return Item
     */
    private static function item(string $label, string $route, string $icon, array $active = [], bool $primary = false, int $count = 0, array $children = []): array
    {
        return ['label' => $label, 'url' => route($route), 'icon' => $icon, 'active' => $active ?: [$route], 'primary' => $primary, 'count' => $count, 'children' => $children];
    }

    /**
     * @param  list<Item|null>  $items
     * @return Section
     */
    private static function section(string $key, ?string $title, array $items): array
    {
        return ['key' => $key, 'title' => $title, 'collapsible' => $title !== null, 'items' => array_values(array_filter($items))];
    }

    /**
     * @return list<Section>
     */
    private static function teacher(User $user): array
    {
        $gate = Gate::forUser($user);
        $can = fn (Permission $permission): bool => $user->checkPermissionTo($permission->value);
        $teaches = ($can(Permission::ClassesManageOwn) || $can(Permission::ClassesManage)) && $gate->allows('viewAny', SchoolClass::class);
        $assesses = $can(Permission::AssessmentsManage);

        $documents = $can(Permission::KnecDocumentsView) ? self::item(__('knec.nav'), 'knec-documents.index', 'documents', ['knec-documents.*'], count: KnecLibrary::newCount($user)) : null;

        $assessments = $assesses ? self::item(__('assessments.title'), 'assessments.index', 'assessments', ['assessments.*', 'exams.*', 'rubrics.*', 'cats.*', 'reports.*', 'sba.*', 'progress.*', 'knec-documents.*'], primary: true, children: array_values(array_filter([
            self::item(__('nav.all_assessments'), 'assessments.index', 'assessments', ['assessments.*']),
            self::item(__('exams.nav'), 'exams.index', 'chart-bar', ['exams.*']),
            self::item(__('rubrics.nav'), 'rubrics.index', 'layers', ['rubrics.*']),
            self::item(__('assessments.cats.title'), 'cats.index', 'timer', ['cats.*']),
            $can(Permission::FormsUse) ? self::item(__('forms.report.nav'), 'reports.index', 'document', ['reports.*']) : null,
            self::item(__('nav.sba'), 'sba.index', 'sba', ['sba.*']),
            self::item(__('nav.progress'), 'progress.index', 'progress', ['progress.*']),
            $documents,
        ]))) : $documents;

        $sections = [
            self::section('main', null, [
                self::item(__('nav.today'), 'home', 'today', ['home'], primary: true),
                $can(Permission::AttendanceMark) ? self::item(__('attendance.nav'), 'attendance.index', 'attendance', ['attendance.*'], primary: true) : null,
                $assessments,
                $can(Permission::TimetableOwn) ? self::item(__('timetable.nav'), 'timetable.today', 'timetable', ['timetable.*']) : null,
                $can(Permission::PlannerOwn) ? self::item(__('planner.nav'), 'planner.index', 'planner', ['planner.*'], primary: true) : null,
                $can(Permission::LessonNotesUse) ? self::item(__('lesson_notes.nav'), 'lesson-notes.index', 'lesson-notes', ['lesson-notes.*']) : null,
                $gate->allows('viewAny', Learner::class) ? self::item(__('learners.nav'), 'learners.index', 'learners', ['learners.*'], primary: ! $assesses) : null,
            ]),
            // Phase F: the classroom records and forms, one collapsed group.
            self::section('records', __('nav.groups.records'), [
                $can(Permission::FormsUse) ? self::item(__('forms.nav'), 'forms.index', 'document', ['forms.*']) : null,
                $can(Permission::RecordsUse) ? self::item(__('records.homework.nav'), 'homework.index', 'notebook', ['homework.*']) : null,
                $can(Permission::RecordsUse) ? self::item(__('records.behaviour.nav'), 'behaviour.index', 'activity', ['behaviour.*']) : null,
                $can(Permission::RecordsUse) ? self::item(__('records.parents.nav'), 'parent-log.index', 'phone', ['parent-log.*']) : null,
                $can(Permission::RecordsUse) ? self::item(__('records.cocurricular.nav'), 'cocurricular.index', 'target', ['cocurricular.*']) : null,
            ]),
            self::section('setup', __('nav.groups.setup'), [
                $teaches ? self::item(__('classes.nav'), 'classes.index', 'classes', ['classes.*']) : null,
                $teaches ? self::item(__('assignments.nav'), 'assignments.index', 'assignments', ['assignments.*']) : null,
                $gate->allows('viewAny', LearningArea::class) ? self::item(__('curriculum.nav'), 'curriculum.index', 'curriculum', ['curriculum.*']) : null,
                $can(Permission::SchoolDayManage) ? self::item(__('nav.school_day'), 'school-day.edit', 'clock', ['school-day.*']) : null,
                $can(Permission::SchoolDayManage) ? self::item(__('grades.nav'), 'grades.edit', 'graduation', ['grades.*']) : null,
            ]),
            self::section('admin', __('nav.groups.admin'), [
                $can(Permission::SchoolMembersApprove) ? self::item(__('nav.join_requests'), 'school.join-requests', 'teacher', ['school.join-requests']) : null,
            ]),
        ];

        return array_values(array_filter($sections, fn (array $section) => $section['items'] !== []));
    }

    /**
     * Unread contact messages (0 until the contact_messages migration has been run).
     */
    private static function unreadMessages(): int
    {
        return Schema::hasTable((new ContactMessage)->getTable()) ? ContactMessage::query()->whereNull('read_at')->count() : 0;
    }

    /**
     * @return list<Section>
     */
    private static function console(): array
    {
        return [
            self::section('main', null, [
                self::item(__('admin.nav.home'), 'admin.home', 'today', ['admin.home'], primary: true),
                self::item(__('admin.nav.schools'), 'admin.schools.index', 'school', ['admin.schools.*'], primary: true),
                self::item(__('admin.nav.claims'), 'admin.claims.index', 'claims', ['admin.claims.*'], primary: true, count: SchoolClaim::acrossSchools()->where('status', ClaimStatus::Pending->value)->count()),
                self::item(__('nav.messages'), 'admin.messages.index', 'messages', ['admin.messages.*'], count: self::unreadMessages()),
                self::item(__('calendar.nav'), 'admin.calendar.index', 'calendar', ['admin.calendar.*'], primary: true),
            ]),
            self::section('admin', __('nav.groups.admin'), [
                self::item(__('knec.admin.nav'), 'admin.knec-documents.index', 'documents', ['admin.knec-documents.*', 'admin.extractions.*']),
                self::item(__('nav.sba_schedule'), 'admin.sba-schedule.index', 'sba', ['admin.sba-schedule.*']),
                self::item(__('forms.templates.nav'), 'admin.form-templates.index', 'document', ['admin.form-templates.*']),
                self::item(__('curriculum.nav'), 'admin.curriculum.index', 'curriculum', ['admin.curriculum.*']),
                self::item(__('nav.scan_accuracy'), 'admin.scan-accuracy', 'chart-bar', ['admin.scan-accuracy']),
            ]),
        ];
    }
}
