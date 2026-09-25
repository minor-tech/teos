<?php

// tests/Feature/Schools/SchoolClaimTest.php

namespace Tests\Feature\Schools;

use App\Enums\ClaimPosition;
use App\Enums\ClaimStatus;
use App\Enums\Role;
use App\Enums\SchoolStatus;
use App\Models\AuditLog;
use App\Models\School;
use App\Models\SchoolClaim;
use App\Support\CurrentSchool;
use Illuminate\Support\Collection;
use Tests\TestCase;

class SchoolClaimTest extends TestCase
{
    private School $school;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::factory()->create(['name' => 'Kamukunji Junior School']);
    }

    private function allClaims(): Collection
    {
        return SchoolClaim::acrossSchools()->get();
    }

    // --- Asking -------------------------------------------------------------

    public function test_a_teacher_can_ask_to_manage_their_own_school(): void
    {
        $teacher = $this->signInAsTeacher($this->school);

        $this->get('/school/claim')->assertOk()->assertSee(__('schools.claim.title', ['school' => 'Kamukunji Junior School']));

        $this->postJson('/school/claim', ['position' => 'principal', 'note' => ' Call me after 4pm '])
            ->assertOk()
            ->assertJson(['redirect' => route('home')]);

        $claim = $this->allClaims()->sole();
        $this->assertSame($this->school->id, $claim->school_id);
        $this->assertSame($teacher->id, $claim->user_id);
        $this->assertSame(ClaimPosition::Principal, $claim->position);
        $this->assertSame('Call me after 4pm', $claim->note);
        $this->assertSame(ClaimStatus::Pending, $claim->status);
        $this->assertSame(SchoolStatus::TeacherMode, $this->school->fresh()->status);
        $this->assertSame(['position' => 'principal'], AuditLog::query()->where('action', 'school.claim_requested')->sole()->details);
    }

    public function test_position_is_required_and_the_note_is_limited(): void
    {
        $this->signInAsTeacher($this->school);

        $this->postJson('/school/claim', ['position' => 'janitor-in-chief', 'note' => str_repeat('a', 501)])
            ->assertJsonValidationErrors(['position', 'note']);

        $this->assertCount(0, $this->allClaims());
    }

    public function test_only_one_pending_request_per_teacher(): void
    {
        $this->signInAsTeacher($this->school);
        $this->postJson('/school/claim', ['position' => 'principal'])->assertOk();

        $this->postJson('/school/claim', ['position' => 'other_staff'])
            ->assertJsonValidationErrors(['position' => __('schools.claim.already_pending')]);
        $this->get('/school/claim')->assertRedirect(route('home'));

        $this->assertCount(1, $this->allClaims());
    }

    public function test_several_teachers_may_ask_for_the_same_school(): void
    {
        $this->signInAsTeacher($this->school);
        $this->postJson('/school/claim', ['position' => 'principal'])->assertOk();

        $this->app['auth']->forgetGuards();
        $this->signInAsTeacher($this->school);
        $this->postJson('/school/claim', ['position' => 'deputy_principal'])->assertOk();

        $this->assertCount(2, $this->allClaims());
    }

    public function test_a_request_cannot_set_its_own_status_or_owner(): void
    {
        $teacher = $this->signInAsTeacher($this->school);
        $other = $this->userWithRole(Role::Teacher, ['school_id' => $this->school->id]);

        $this->postJson('/school/claim', ['position' => 'principal', 'status' => 'approved', 'user_id' => $other->id, 'school_id' => 999])
            ->assertOk();

        $claim = $this->allClaims()->sole();
        $this->assertSame(ClaimStatus::Pending, $claim->status);
        $this->assertSame($teacher->id, $claim->user_id);
        $this->assertSame($this->school->id, $claim->school_id);
    }

    public function test_claimed_and_suspended_schools_cannot_be_claimed(): void
    {
        foreach ([SchoolStatus::Claimed, SchoolStatus::Suspended] as $status) {
            $school = School::factory()->create(['status' => $status]);
            $this->app['auth']->forgetGuards();
            $this->signIn($this->userWithRole(Role::Teacher, ['school_id' => $school->id]));

            if ($status === SchoolStatus::Suspended) {
                // A suspended school's teachers are signed out before reaching the page.
                $this->get('/school/claim')->assertRedirect(route('login'));

                continue;
            }

            $this->get('/school/claim')->assertForbidden();
            $this->postJson('/school/claim', ['position' => 'principal'])->assertForbidden();
        }

        $this->assertCount(0, $this->allClaims());
    }

    public function test_school_admins_the_super_admin_and_guests_cannot_ask(): void
    {
        $this->get('/school/claim')->assertRedirect(route('login'));

        $this->signInAsSchoolAdmin($this->school);
        $this->get('/school/claim')->assertForbidden();

        $this->app['auth']->forgetGuards();
        $this->signInAsSuperAdmin();
        $this->postJson('/school/claim', ['position' => 'principal'])->assertForbidden();

        $this->assertCount(0, $this->allClaims());
    }

    // --- Cancelling ------------------------------------------------------------

    public function test_a_teacher_can_cancel_their_own_pending_request(): void
    {
        $this->signInAsTeacher($this->school);
        $this->postJson('/school/claim', ['position' => 'principal'])->assertOk();
        $claim = $this->allClaims()->sole();

        $this->postJson(route('school.claim.cancel', $claim))->assertOk()->assertJson(['redirect' => route('home')]);

        $this->assertSame(ClaimStatus::Cancelled, $claim->fresh()->status);
        $this->assertSame(1, AuditLog::query()->where('action', 'school.claim_cancelled')->count());

        // Already cancelled: refused. A new request is allowed again.
        $this->postJson(route('school.claim.cancel', $claim))->assertForbidden();
        $this->postJson('/school/claim', ['position' => 'principal'])->assertOk();
    }

    public function test_a_colleague_gets_404_for_someone_elses_claim(): void
    {
        $owner = $this->userWithRole(Role::Teacher, ['school_id' => $this->school->id]);
        $claim = app(CurrentSchool::class)->runFor($this->school, function () use ($owner) {
            $claim = new SchoolClaim(['position' => 'principal']);
            $claim->forceFill(['user_id' => $owner->id])->save();

            return $claim;
        });

        $this->signInAsTeacher($this->school);

        $this->postJson(route('school.claim.cancel', $claim))->assertNotFound();
        $this->assertSame(ClaimStatus::Pending, $claim->fresh()->status);
    }

    public function test_a_teacher_in_another_school_gets_404(): void
    {
        $owner = $this->userWithRole(Role::Teacher, ['school_id' => $this->school->id]);
        $claim = app(CurrentSchool::class)->runFor($this->school, function () use ($owner) {
            $claim = new SchoolClaim(['position' => 'principal']);
            $claim->forceFill(['user_id' => $owner->id])->save();

            return $claim;
        });

        $this->signInAsTeacher();

        $this->postJson(route('school.claim.cancel', $claim))->assertNotFound();
    }

    // --- Home card -------------------------------------------------------------

    public function test_home_invites_a_teacher_to_ask_then_shows_the_pending_request(): void
    {
        $this->signInAsTeacher($this->school);

        $this->get('/')->assertSee(__('schools.claim.invite_card'))->assertSee(route('school.claim'));

        $this->postJson('/school/claim', ['position' => 'principal'])->assertOk();

        $this->get('/')
            ->assertSee(__('schools.claim.pending_card', ['school' => 'Kamukunji Junior School']))
            ->assertSee(__('schools.claim.cancel'))
            ->assertDontSee(__('schools.claim.invite_card'));
    }

    public function test_home_shows_no_claim_card_to_school_admins_or_the_super_admin(): void
    {
        $this->signInAsSchoolAdmin($this->school);
        $this->get('/')->assertOk()->assertDontSee(__('schools.claim.invite_card'));

        $this->app['auth']->forgetGuards();
        $this->signInAsSuperAdmin();
        $this->get('/admin')->assertOk()->assertDontSee(__('schools.claim.invite_card'));
    }
}
