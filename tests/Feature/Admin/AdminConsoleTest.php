<?php

// tests/Feature/Admin/AdminConsoleTest.php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Enums\SchoolPlan;
use App\Enums\SchoolStatus;
use App\Models\AuditLog;
use App\Models\School;
use App\Models\SchoolClaim;
use App\Models\User;
use App\Support\Audit;
use App\Support\CurrentSchool;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminConsoleTest extends TestCase
{
    private function pendingClaim(School $school): SchoolClaim
    {
        $teacher = $this->userWithRole(Role::Teacher, ['school_id' => $school->id]);

        return app(CurrentSchool::class)->runFor($school, function () use ($teacher) {
            $claim = new SchoolClaim(['position' => 'principal', 'note' => 'Call me']);
            $claim->forceFill(['user_id' => $teacher->id])->save();

            return $claim;
        });
    }

    // --- Access -------------------------------------------------------------------

    /**
     * @return array<string, array{string, string}>
     */
    public static function consolePages(): array
    {
        return [
            'home' => ['GET', '/admin'],
            'schools' => ['GET', '/admin/schools'],
            'school' => ['GET', '/admin/schools/{id}'],
            'suspend screen' => ['GET', '/admin/schools/{id}/suspend'],
            'suspend' => ['POST', '/admin/schools/{id}/suspend'],
            'unsuspend' => ['POST', '/admin/schools/{id}/unsuspend'],
            'plan' => ['POST', '/admin/schools/{id}/plan'],
        ];
    }

    #[DataProvider('consolePages')]
    public function test_only_the_super_admin_can_use_the_console(string $method, string $uri): void
    {
        $school = School::factory()->create();
        $uri = str_replace('{id}', (string) $school->id, $uri);

        $this->call($method, $uri)->assertRedirect(route('login'));

        foreach ([Role::Teacher, Role::SchoolAdmin] as $role) {
            $this->app['auth']->forgetGuards();
            $this->signIn($this->userWithRole($role, ['school_id' => $school->id]));
            $this->call($method, $uri, ['reason' => 'x', 'plan' => 'school'])->assertForbidden();
        }

        $this->assertSame(SchoolStatus::TeacherMode, $school->fresh()->status);
        $this->assertSame(SchoolPlan::None, $school->fresh()->plan);
    }

    public function test_the_super_admin_lands_on_the_console_with_real_navigation(): void
    {
        $this->signInAsSuperAdmin();

        $this->get('/')->assertRedirect(route('admin.home'));
        $this->get('/admin')
            ->assertOk()
            ->assertSee(route('admin.schools.index'))
            ->assertSee('aria-current="page"', false);
    }

    public function test_teachers_keep_the_placeholder_navigation(): void
    {
        $this->signInAsTeacher();

        $this->get('/')->assertOk()->assertDontSee(route('admin.schools.index'));
    }

    // --- Console home -------------------------------------------------------------

    public function test_the_console_home_shows_what_needs_attention(): void
    {
        $new = School::factory()->create(['name' => 'Brand New JS']);
        $old = School::factory()->create(['name' => 'Old JS', 'created_at' => now()->subDays(30)]);
        $this->pendingClaim($new);
        $this->pendingClaim($old);
        $this->signInAsSuperAdmin();

        $this->get('/admin')
            ->assertOk()
            ->assertSee(trans_choice('admin.home.pending_claims', 2, ['count' => 2]))
            ->assertSee('Brand New JS')
            ->assertDontSee('Old JS');
    }

    // --- Schools list -------------------------------------------------------------

    public function test_the_list_shows_counts_and_can_be_searched_and_filtered(): void
    {
        $kamukunji = School::factory()->create(['name' => 'Kamukunji Junior School', 'county' => 'Nairobi City']);
        School::factory()->create(['name' => 'Moi Avenue JS', 'county' => 'Nairobi City']);
        School::factory()->suspended()->create(['name' => 'Nyeri Hill JS', 'county' => 'Nyeri']);
        User::factory()->count(3)->create(['school_id' => $kamukunji->id]);
        $this->pendingClaim($kamukunji);
        $this->signInAsSuperAdmin();

        $this->get('/admin/schools')
            ->assertOk()
            ->assertSee('Kamukunji Junior School')
            ->assertSee(trans_choice('admin.schools.teachers', 4, ['count' => 4]))
            ->assertSee(trans_choice('admin.schools.pending_claims', 1, ['count' => 1]));

        $this->get('/admin/schools?q=kamukunji+js')->assertSee('Kamukunji Junior School')->assertDontSee('Moi Avenue JS');
        $this->get('/admin/schools?county=Nyeri')->assertSee('Nyeri Hill JS')->assertDontSee('Moi Avenue JS');
        $this->get('/admin/schools?status=suspended')->assertSee('Nyeri Hill JS')->assertDontSee('Kamukunji Junior School');
    }

    public function test_the_list_shows_25_per_page_with_a_fixed_number_of_queries(): void
    {
        $this->signInAsSuperAdmin();
        $this->get('/admin/schools'); // warm-up: roles and permissions load once per test

        $queriesFor = function (int $count): int {
            School::query()->forceDelete();
            School::factory()->count($count)->create();

            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get('/admin/schools')->assertOk();
            DB::disableQueryLog();

            return count(DB::getQueryLog());
        };

        $this->assertSame($queriesFor(3), $queriesFor(30));
        $this->get('/admin/schools?page=2')->assertOk()->assertSee('page=1', false);
    }

    // --- School detail ------------------------------------------------------------

    public function test_the_detail_page_shows_facts_teachers_and_claims(): void
    {
        $school = School::factory()->create(['name' => 'Kamukunji Junior School', 'knec_code' => 'AB123']);
        $teacher = $this->userWithRole(Role::Teacher, ['school_id' => $school->id, 'name' => 'Amina Wanjiru', 'phone' => '0712345678']);
        Audit::record('user.login', $teacher, $teacher);
        $this->pendingClaim($school);
        $this->signInAsSuperAdmin();

        $this->get(route('admin.schools.show', $school))
            ->assertOk()
            ->assertSee('AB123')
            ->assertSee('Amina Wanjiru')
            ->assertSee('0712345678')
            ->assertSee(Role::Teacher->label())
            ->assertSee(__('admin.schools.no_admin'))
            ->assertSee('Call me')
            ->assertSee(__('admin.schools.suspend'));
    }

    public function test_teachers_last_sign_in_uses_a_fixed_number_of_queries(): void
    {
        $school = School::factory()->create();
        $this->signInAsSuperAdmin();
        $this->get(route('admin.schools.show', $school)); // warm-up: roles and permissions load once per test

        $queriesFor = function (int $count) use ($school): int {
            User::factory()->count($count)->create(['school_id' => $school->id])
                ->each(fn (User $user) => Audit::record('user.login', $user, $user));

            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get(route('admin.schools.show', $school))->assertOk();
            DB::disableQueryLog();

            return count(DB::getQueryLog());
        };

        $this->assertSame($queriesFor(2), $queriesFor(8));
    }

    public function test_a_missing_school_answers_404(): void
    {
        $this->signInAsSuperAdmin();

        $this->get('/admin/schools/999999')->assertNotFound();
    }

    // --- Suspend, unsuspend, plan ------------------------------------------------------

    public function test_suspending_needs_a_reason_and_signs_the_teachers_out(): void
    {
        $school = School::factory()->create(['name' => 'Kamukunji Junior School']);
        $teacher = $this->userWithRole(Role::Teacher, ['school_id' => $school->id]);
        $admin = $this->signInAsSuperAdmin();

        $this->get(route('admin.schools.suspend.confirm', $school))
            ->assertOk()
            ->assertSee(trans_choice('admin.schools.suspend_warning', 1, ['count' => 1]));

        $this->postJson(route('admin.schools.suspend', $school), ['reason' => ''])->assertJsonValidationErrors('reason');
        $this->assertSame(SchoolStatus::TeacherMode, $school->fresh()->status);

        $this->postJson(route('admin.schools.suspend', $school), ['reason' => 'Duplicate of another school'])
            ->assertOk()
            ->assertJson(['redirect' => route('admin.schools.show', $school)]);

        $this->assertSame(SchoolStatus::Suspended, $school->fresh()->status);
        $log = AuditLog::query()->where('action', 'school.status_changed')->sole();
        $this->assertSame($admin->id, $log->actor_id);
        $this->assertSame('Duplicate of another school', $log->details['reason']);

        // The school's teacher is signed out on their next click.
        $this->app['auth']->forgetGuards();
        $this->actingAs($teacher)->get('/')->assertRedirect(route('login'));
    }

    public function test_unsuspending_returns_to_teacher_mode_or_claimed(): void
    {
        $withoutAdmin = School::factory()->suspended()->create();
        $withAdmin = School::factory()->suspended()->create();
        $this->userWithRole(Role::SchoolAdmin, ['school_id' => $withAdmin->id]);
        $this->signInAsSuperAdmin();

        $this->postJson(route('admin.schools.unsuspend', $withoutAdmin))->assertOk();
        $this->postJson(route('admin.schools.unsuspend', $withAdmin))->assertOk();

        $this->assertSame(SchoolStatus::TeacherMode, $withoutAdmin->fresh()->status);
        $this->assertSame(SchoolStatus::Claimed, $withAdmin->fresh()->status);
    }

    public function test_the_plan_can_be_changed_and_is_audited(): void
    {
        $school = School::factory()->create();
        $this->signInAsSuperAdmin();

        $this->postJson(route('admin.schools.plan', $school), ['plan' => 'nonsense'])->assertJsonValidationErrors('plan');
        $this->postJson(route('admin.schools.plan', $school), ['plan' => 'school'])->assertOk();

        $this->assertSame(SchoolPlan::School, $school->fresh()->plan);
        $this->assertSame(['from' => 'none', 'to' => 'school'], AuditLog::query()->where('action', 'school.plan_changed')->sole()->details);
    }

    public function test_claimed_cannot_be_set_by_hand(): void
    {
        $school = School::factory()->create();
        $this->signInAsSuperAdmin();

        $this->postJson(route('admin.schools.suspend', $school), ['reason' => 'x', 'status' => 'claimed'])->assertOk();
        $this->postJson(route('admin.schools.unsuspend', $school))->assertOk();

        $this->assertSame(SchoolStatus::TeacherMode, $school->fresh()->status);
    }
}
