<?php

// tests/Feature/NavigationTest.php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\ScanKind;
use App\Enums\ScanStatus;
use App\Models\Scan;
use App\Models\User;
use App\Support\MoreMenu;
use App\Support\Navigation;
use App\Support\NavState;
use Tests\TestCase;

class NavigationTest extends TestCase
{
    private function readyScan(User $teacher): void
    {
        (new Scan)->forceFill([
            'school_id' => $teacher->school_id, 'user_id' => $teacher->id, 'kind' => ScanKind::ClassList->value,
            'status' => ScanStatus::Ready->value, 'pages' => 1,
        ])->save();
    }

    public function test_the_teacher_menu_is_the_main_list_then_school_setup_with_settings_pinned(): void
    {
        $teacher = $this->signInAsTeacher();
        $sections = Navigation::sections($teacher);

        $this->assertSame(['main', 'records', 'setup'], array_column($sections, 'key'));
        $this->assertSame([__('forms.nav'), __('records.homework.nav'), __('records.behaviour.nav'), __('records.parents.nav'), __('records.cocurricular.nav')], array_column($sections[1]['items'], 'label'));
        $this->assertSame(
            [__('nav.today'), __('attendance.nav'), __('assessments.title'), __('timetable.nav'), __('planner.nav'), __('lesson_notes.nav'), __('learners.nav')],
            array_column($sections[0]['items'], 'label'),
        );
        $this->assertNull($sections[0]['title']);
        $this->assertSame([__('classes.nav'), __('assignments.nav'), __('curriculum.nav'), __('nav.school_day'), __('grades.nav')], array_column($sections[2]['items'], 'label'));

        // Scans and reminders are in the top bar, Settings is pinned: none of them is in a group.
        $labels = array_column(array_merge(...array_column($sections, 'items')), 'label');
        $this->assertNotContains(__('nav.scans'), $labels);
        $this->assertNotContains(__('nav.reminders'), $labels);
        $this->assertNotContains(__('nav.settings'), $labels);

        $this->get('/')->assertOk()
            ->assertSee('class="teos-sidebar-foot"', false)
            ->assertSee('data-teos-rail-toggle', false);
    }

    public function test_school_setup_is_closed_unless_opened_or_the_page_is_inside_it(): void
    {
        $teacher = $this->signInAsTeacher();

        $this->get('/')->assertSee('class="teos-menu-group is-closed" data-teos-nav-group="setup"', false)->assertSee('aria-expanded="false"', false);
        $this->get(route('classes.index'))->assertSee('class="teos-menu-group" data-teos-nav-group="setup"', false);

        // Opened by this teacher (the cookie the sidebar writes)...
        $this->withUnencryptedCookie(NavState::COOKIE, $teacher->id.':setup')
            ->get('/')->assertSee('class="teos-menu-group" data-teos-nav-group="setup"', false);

        // ...but another user's choices on the same computer don't count.
        $this->withUnencryptedCookie(NavState::COOKIE, ($teacher->id + 1).':setup,rail')
            ->get('/')->assertSee('class="teos-menu-group is-closed" data-teos-nav-group="setup"', false)->assertDontSee('teos-has-sidebar teos-rail', false);
    }

    public function test_collapse_is_remembered_as_the_icon_rail(): void
    {
        $teacher = $this->signInAsTeacher();

        $this->withUnencryptedCookie(NavState::COOKIE, $teacher->id.':rail')
            ->get('/')->assertSee('class="teos-has-sidebar teos-rail"', false)->assertSee('aria-pressed="true"', false);
    }

    public function test_assessments_shows_its_sub_items_only_inside_the_section(): void
    {
        $this->signInAsTeacher();

        $this->get('/')->assertDontSee('teos-menu-sub', false);
        $this->get(route('sba.index'))->assertOk()
            ->assertSee('teos-menu-sub', false)
            ->assertSee(__('nav.all_assessments'))
            ->assertSee('class="teos-menu-sublink is-active"', false)
            ->assertSeeInOrder(['teos-menu-sublink is-active', 'aria-current="page"', __('nav.sba')], false);
    }

    public function test_the_top_bar_scan_button_counts_scans_waiting_for_review(): void
    {
        $teacher = $this->signInAsTeacher();

        $this->get('/')->assertSee('data-teos-scans-waiting="0"', false);

        $this->readyScan($teacher);
        $this->readyScan($teacher);
        $this->get('/')->assertSee('data-teos-scans-waiting="2"', false)
            ->assertSee(trans_choice('nav.scans_waiting', 2, ['count' => 2]));
    }

    public function test_the_admin_group_is_only_for_school_admins_and_the_super_admin(): void
    {
        $this->assertNotContains('admin', array_column(Navigation::sections($this->signInAsTeacher()), 'key'));

        $admin = $this->userWithRole(Role::SchoolAdmin);
        $sections = Navigation::sections($admin);
        $this->assertSame('admin', end($sections)['key']);
        $this->assertSame([__('nav.join_requests')], array_column(end($sections)['items'], 'label'));

        $superAdmin = $this->userWithRole(Role::SuperAdmin);
        $console = Navigation::sections($superAdmin);
        $this->assertSame(['main', 'admin'], array_column($console, 'key'));
        $this->assertSame([__('knec.admin.nav'), __('nav.sba_schedule'), __('forms.templates.nav'), __('curriculum.nav'), __('nav.scan_accuracy')], array_column($console[1]['items'], 'label'));
    }

    public function test_the_phone_bar_and_more_sheet_follow_the_same_groups(): void
    {
        $teacher = $this->signInAsTeacher();

        $this->assertSame([__('nav.today'), __('attendance.nav'), __('assessments.title'), __('planner.nav')], array_column(Navigation::primary($teacher), 'label'));

        $more = MoreMenu::for($teacher);
        $this->assertSame(['main', 'records', 'setup', 'account'], array_column($more, 'key'));
        // Assessments is in the bottom bar; its other pages still have a way in from More.
        $this->assertSame([__('exams.nav'), __('rubrics.nav'), __('assessments.cats.title'), __('forms.report.nav'), __('nav.sba'), __('nav.progress'), __('knec.nav'), __('timetable.nav'), __('lesson_notes.nav'), __('learners.nav')], array_column($more[0]['items'], 'label'));
        $this->assertContains(__('nav.settings'), array_column($more[3]['items'], 'label'));
    }
}
