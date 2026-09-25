<?php

// tests/Feature/Admin/AdminClaimsTest.php

namespace Tests\Feature\Admin;

use App\Enums\ClaimStatus;
use App\Enums\Role;
use App\Enums\SchoolStatus;
use App\Models\AuditLog;
use App\Models\School;
use App\Models\SchoolClaim;
use App\Models\User;
use App\Support\CurrentSchool;
use Tests\TestCase;

class AdminClaimsTest extends TestCase
{
    private School $school;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::factory()->create(['name' => 'Kamukunji Junior School']);
    }

    private function claimBy(User $teacher, ?School $school = null, string $position = 'principal'): SchoolClaim
    {
        return app(CurrentSchool::class)->runFor($school ?? $this->school, function () use ($teacher, $position) {
            $claim = new SchoolClaim(['position' => $position, 'note' => 'Call me after 4pm']);
            $claim->forceFill(['user_id' => $teacher->id])->save();

            return $claim;
        });
    }

    private function teacher(?School $school = null, string $name = 'Amina Wanjiru'): User
    {
        return $this->userWithRole(Role::Teacher, ['school_id' => ($school ?? $this->school)->id, 'name' => $name]);
    }

    // --- Access and list ---------------------------------------------------------

    public function test_only_the_super_admin_reaches_the_claims_pages(): void
    {
        $claim = $this->claimBy($this->teacher());

        foreach ([Role::Teacher, Role::SchoolAdmin] as $role) {
            $this->app['auth']->forgetGuards();
            $this->signIn($this->userWithRole($role, ['school_id' => $this->school->id]));

            $this->get('/admin/claims')->assertForbidden();
            $this->get(route('admin.claims.show', $claim->id))->assertForbidden();
            $this->postJson(route('admin.claims.approve', $claim->id))->assertForbidden();
            $this->postJson(route('admin.claims.reject', $claim->id), ['reason' => 'x'])->assertForbidden();
        }

        $this->assertSame(ClaimStatus::Pending, $claim->fresh()->status);
    }

    public function test_pending_claims_are_listed_oldest_first_and_can_be_filtered(): void
    {
        $older = School::factory()->create(['name' => 'Older School']);
        $newer = School::factory()->create(['name' => 'Newer School']);
        $this->claimBy($this->teacher($older), $older);
        $this->claimBy($this->teacher($newer), $newer);
        $this->signInAsSuperAdmin();

        $this->get('/admin/claims')->assertOk()->assertSeeInOrder(['Older School', 'Newer School']);
        $this->get('/admin/claims?status=approved')->assertOk()->assertSee(__('admin.claims.none'));
    }

    public function test_the_claim_screen_shows_who_is_asking_with_a_call_link(): void
    {
        $claimant = $this->userWithRole(Role::Teacher, ['school_id' => $this->school->id, 'name' => 'Amina Wanjiru', 'phone' => '0712345678']);
        $claim = $this->claimBy($claimant);
        $this->signInAsSuperAdmin();

        $this->get(route('admin.claims.show', $claim->id))
            ->assertOk()
            ->assertSee('Amina Wanjiru')
            ->assertSee('href="tel:+254712345678"', false)
            ->assertSee('Call me after 4pm')
            ->assertSee(__('admin.claims.approve'));
    }

    public function test_the_nav_and_console_home_show_the_waiting_count(): void
    {
        $this->claimBy($this->teacher());
        $this->signInAsSuperAdmin();

        $this->get('/admin')
            ->assertSee('class="teos-nav-count"', false)
            ->assertSee(route('admin.claims.index'));
    }

    public function test_a_missing_claim_answers_404(): void
    {
        $this->signInAsSuperAdmin();

        $this->get('/admin/claims/999999')->assertNotFound();
    }

    // --- Approving -------------------------------------------------------------------

    public function test_approving_makes_the_claimant_school_admin_and_the_school_claimed(): void
    {
        $claimant = $this->teacher();
        $claim = $this->claimBy($claimant);
        $rival = $this->claimBy($this->teacher(name: 'Brian Omondi'), position: 'deputy_principal');
        $admin = $this->signInAsSuperAdmin();

        $this->postJson(route('admin.claims.approve', $claim->id))
            ->assertOk()
            ->assertJson(['redirect' => route('admin.claims.index')]);

        $claim->refresh();
        $this->assertSame(ClaimStatus::Approved, $claim->status);
        $this->assertSame($admin->id, $claim->decided_by);
        $this->assertNotNull($claim->decided_at);

        $claimant->refresh();
        $this->assertTrue($claimant->hasRole(Role::SchoolAdmin->value));
        $this->assertTrue($claimant->hasRole(Role::Teacher->value));
        $this->assertSame(SchoolStatus::Claimed, $this->school->fresh()->status);

        $rival->refresh();
        $this->assertSame(ClaimStatus::Rejected, $rival->status);
        $this->assertSame(__('admin.claims.auto_rejected'), $rival->decision_reason);

        foreach (['school.claim_approved', 'school.status_changed', 'user.role_given', 'school.claim_rejected'] as $action) {
            $this->assertSame(1, AuditLog::query()->where('action', $action)->where('actor_id', $admin->id)->count(), $action);
        }
    }

    public function test_the_new_school_admin_sees_the_news_on_home(): void
    {
        $claimant = $this->teacher();
        $claim = $this->claimBy($claimant);
        $this->signInAsSuperAdmin();
        $this->postJson(route('admin.claims.approve', $claim->id))->assertOk();

        $this->app['auth']->forgetGuards();
        $this->signIn($claimant->fresh());

        $this->get('/')
            ->assertOk()
            ->assertSee(__('schools.claim.approved_card', ['school' => 'Kamukunji Junior School']))
            ->assertDontSee(__('schools.claim.invite_card'));

        $this->travel(8)->days();
        $this->get('/')->assertDontSee(__('schools.claim.approved_card', ['school' => 'Kamukunji Junior School']));
    }

    public function test_a_claim_for_a_suspended_or_claimed_school_cannot_be_approved(): void
    {
        $claim = $this->claimBy($this->teacher());
        $this->signInAsSuperAdmin();

        foreach ([SchoolStatus::Suspended, SchoolStatus::Claimed] as $status) {
            $this->school->forceFill(['status' => $status])->save();

            $this->postJson(route('admin.claims.approve', $claim->id))->assertForbidden();
            $this->get(route('admin.claims.show', $claim->id))->assertSee(__('admin.claims.school_not_available'));
        }

        $this->assertSame(ClaimStatus::Pending, $claim->fresh()->status);
    }

    public function test_a_decided_claim_cannot_be_decided_again(): void
    {
        $claim = $this->claimBy($this->teacher());
        $this->signInAsSuperAdmin();
        $this->postJson(route('admin.claims.reject', $claim->id), ['reason' => 'Could not reach you'])->assertOk();

        $this->postJson(route('admin.claims.approve', $claim->id))->assertForbidden();
        $this->postJson(route('admin.claims.reject', $claim->id), ['reason' => 'again'])->assertForbidden();
    }

    // --- Rejecting ---------------------------------------------------------------

    public function test_rejecting_needs_a_reason_the_teacher_sees_and_they_can_ask_again(): void
    {
        $claimant = $this->teacher();
        $claim = $this->claimBy($claimant);
        $admin = $this->signInAsSuperAdmin();

        $this->postJson(route('admin.claims.reject', $claim->id), ['reason' => ''])->assertJsonValidationErrors('reason');
        $this->postJson(route('admin.claims.reject', $claim->id), ['reason' => 'Could not reach you by phone'])->assertOk();

        $claim->refresh();
        $this->assertSame(ClaimStatus::Rejected, $claim->status);
        $this->assertSame('Could not reach you by phone', $claim->decision_reason);
        $this->assertSame(['reason' => 'Could not reach you by phone'], AuditLog::query()->where('action', 'school.claim_rejected')->where('actor_id', $admin->id)->sole()->details);
        $this->assertSame(SchoolStatus::TeacherMode, $this->school->fresh()->status);

        $this->app['auth']->forgetGuards();
        $this->signIn($claimant->fresh());

        $this->get('/')
            ->assertSee(__('schools.claim.rejected_card', ['school' => 'Kamukunji Junior School', 'reason' => 'Could not reach you by phone']))
            ->assertSee(__('schools.claim.invite_card'));

        $this->postJson('/school/claim', ['position' => 'principal'])->assertOk();
    }
}
