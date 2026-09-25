<?php

// tests/Feature/Admin/SupportModeTest.php

namespace Tests\Feature\Admin;

use App\Actions\Schools\RequestToJoinSchool;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\School;
use App\Models\SupportSession;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class SupportModeTest extends TestCase
{
    private School $school;

    private User $superAdmin;

    private User $teacher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::factory()->create(['name' => 'Kamukunji Junior School']);
        $this->teacher = $this->userWithRole(Role::Teacher, ['school_id' => $this->school->id, 'name' => 'Amina Wanjiru', 'password' => 'teacher-pass-1']);
        $this->superAdmin = $this->signInAsSuperAdmin();
    }

    private function start(?User $target = null, string $reason = 'Teacher called for help'): TestResponse
    {
        return $this->postJson(route('admin.support.start', $target ?? $this->teacher), ['reason' => $reason]);
    }

    // --- Starting --------------------------------------------------------------------

    public function test_the_super_admin_can_sign_in_as_a_teacher(): void
    {
        $this->get(route('admin.schools.show', $this->school))->assertSee(route('admin.support.confirm', $this->teacher));
        $this->get(route('admin.support.confirm', $this->teacher))->assertOk()->assertSee(__('admin.support.confirm_title', ['name' => 'Amina Wanjiru']));

        $this->start()->assertOk()->assertJson(['redirect' => route('home')]);

        $this->assertAuthenticatedAs($this->teacher);
        $this->get('/')
            ->assertOk()
            ->assertSee(__('admin.support.banner', ['name' => 'Amina Wanjiru', 'school' => 'Kamukunji Junior School']))
            ->assertSee(route('support.exit'))
            ->assertDontSee(route('logout'));

        $session = SupportSession::query()->sole();
        $this->assertSame($this->superAdmin->id, $session->super_admin_id);
        $this->assertSame($this->teacher->id, $session->user_id);
        $this->assertSame('Teacher called for help', $session->reason);
        $this->assertNull($session->ended_at);
    }

    public function test_the_reason_is_required(): void
    {
        $this->start(reason: '')->assertJsonValidationErrors('reason');

        $this->assertAuthenticatedAs($this->superAdmin);
        $this->assertSame(0, SupportSession::query()->count());
    }

    public function test_some_users_cannot_be_signed_in_as(): void
    {
        $cases = [
            'super admin' => $this->userWithRole(Role::SuperAdmin),
            'deactivated' => $this->userWithRole(Role::Teacher, ['is_active' => false]),
            'suspended school' => $this->userWithRole(Role::Teacher, ['school_id' => School::factory()->suspended()]),
        ];

        foreach ($cases as $case => $target) {
            $this->start($target)->assertForbidden();
        }

        $this->assertAuthenticatedAs($this->superAdmin);
        $this->assertSame(0, SupportSession::query()->count());
    }

    public function test_only_the_super_admin_can_start_support(): void
    {
        $this->app['auth']->forgetGuards();
        $this->signIn($this->userWithRole(Role::SchoolAdmin, ['school_id' => $this->school->id]));

        $this->start()->assertForbidden();
        $this->assertSame(0, SupportSession::query()->count());
    }

    public function test_support_cannot_be_nested(): void
    {
        $other = $this->userWithRole(Role::Teacher, ['school_id' => $this->school->id]);
        $this->start()->assertOk();

        // Now signed in as the teacher, who has no console permission at all.
        $this->start($other)->assertForbidden();
        $this->assertSame(1, SupportSession::query()->count());
    }

    // --- While in support ---------------------------------------------------------------

    public function test_password_terms_and_claims_are_blocked(): void
    {
        $this->start()->assertOk();

        $this->get('/password/change')->assertForbidden();
        $this->putJson('/password/change', ['current_password' => 'teacher-pass-1', 'password' => 'new-pass-456', 'password_confirmation' => 'new-pass-456'])->assertForbidden();
        $this->postJson('/legal/accept', ['accept_legal' => '1'])->assertForbidden();
        $this->postJson('/school/claim', ['position' => 'principal'])->assertForbidden();

        $this->assertTrue(Hash::check('teacher-pass-1', $this->teacher->fresh()->password));
    }

    public function test_the_forced_screens_are_skipped_so_support_sees_the_app(): void
    {
        $this->teacher->forceFill(['must_change_password' => true])->save();
        $this->start()->assertOk();

        config(['teos.legal.terms_version' => 'v2']);

        $this->get('/')->assertOk();
    }

    public function test_actions_in_support_are_logged_with_the_super_admin(): void
    {
        $this->start()->assertOk();

        $this->postJson('/support/exit')->assertOk();

        $this->assertSame(0, AuditLog::query()->where('action', 'user.login')->count());
        $this->assertSame(1, AuditLog::query()->where('action', 'support.started')->where('actor_id', $this->superAdmin->id)->count());
        $this->assertSame(1, AuditLog::query()->where('action', 'support.ended')->where('actor_id', $this->superAdmin->id)->count());
    }

    public function test_audit_rows_written_during_support_carry_support_by(): void
    {
        $claimed = School::factory()->claimed()->create();
        $schoolAdmin = $this->userWithRole(Role::SchoolAdmin, ['school_id' => $claimed->id]);
        $waiting = $this->userWithRole(Role::Teacher, ['school_id' => $claimed->id]);
        $joinRequest = app(RequestToJoinSchool::class)->handle($waiting, $claimed);

        // Help a stuck school admin: approve a join request on their behalf.
        $this->start($schoolAdmin)->assertOk();
        $this->postJson(route('school.join-requests.approve', $joinRequest->id))->assertOk();

        $log = AuditLog::query()->where('action', 'school.join_approved')->sole();
        $this->assertSame($schoolAdmin->id, $log->actor_id);
        $this->assertSame($this->superAdmin->id, $log->details['support_by']);
        $this->assertFalse($waiting->fresh()->awaiting_approval);
    }

    // --- Ending -----------------------------------------------------------------------

    public function test_exit_returns_to_the_console_as_the_super_admin(): void
    {
        $this->start()->assertOk();

        $this->postJson('/support/exit')->assertOk()->assertJson(['redirect' => route('admin.home')]);

        $this->assertAuthenticatedAs($this->superAdmin);
        $this->get('/admin')->assertOk()->assertDontSee(__('admin.support.exit'));
        $this->assertSame(SupportSession::ENDED_BY_EXIT, SupportSession::query()->sole()->ended_by);
    }

    public function test_exit_answers_404_when_not_in_support_mode(): void
    {
        $this->post('/support/exit')->assertNotFound();
    }

    public function test_signing_out_in_support_mode_only_ends_support(): void
    {
        $this->start()->assertOk();

        $this->post('/logout')->assertRedirect(route('admin.home'));

        $this->assertAuthenticatedAs($this->superAdmin);
        $this->assertSame(SupportSession::ENDED_BY_SIGN_OUT, SupportSession::query()->sole()->ended_by);
    }

    public function test_support_ends_after_60_minutes(): void
    {
        $this->start()->assertOk();

        $this->travel(61)->minutes();

        $this->get('/')->assertRedirect(route('admin.home'));
        $this->assertAuthenticatedAs($this->superAdmin);
        $this->assertSame(SupportSession::ENDED_BY_TIMEOUT, SupportSession::query()->sole()->ended_by);
    }

    // --- The teacher is told --------------------------------------------------------------

    public function test_the_teacher_sees_that_support_signed_in_for_7_days(): void
    {
        $this->start()->assertOk();
        $this->postJson('/support/exit')->assertOk();

        // The teacher uses their own browser: a fresh session.
        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->signIn($this->teacher->fresh());

        $this->get('/')->assertSee(__('admin.support.teacher_notice', ['date' => now()->format('j M')]));

        $this->travel(8)->days();
        $this->get('/')->assertDontSee(__('admin.support.teacher_notice', ['date' => now()->subDays(8)->format('j M')]));
    }
}
