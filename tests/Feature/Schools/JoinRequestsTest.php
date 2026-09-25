<?php

// tests/Feature/Schools/JoinRequestsTest.php

namespace Tests\Feature\Schools;

use App\Actions\Schools\CountColleagues;
use App\Actions\Schools\RequestToJoinSchool;
use App\Enums\JoinRequestStatus;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\School;
use App\Models\SchoolJoinRequest;
use App\Models\User;
use App\Support\CurrentSchool;
use Illuminate\Support\Facades\Route;
use Tests\Fixtures\SchoolNote;
use Tests\TestCase;

class JoinRequestsTest extends TestCase
{
    private School $school;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::factory()->claimed()->create(['name' => 'Kamukunji Junior School']);
        $this->admin = $this->userWithRole(Role::SchoolAdmin, ['school_id' => $this->school->id]);
    }

    /**
     * A teacher who signed up and asked to join $school (or the claimed school).
     */
    private function waitingTeacher(?School $school = null, string $name = 'Amina Wanjiru'): User
    {
        $teacher = $this->userWithRole(Role::Teacher, ['school_id' => ($school ?? $this->school)->id, 'name' => $name, 'tsc_number' => '123456']);
        app(RequestToJoinSchool::class)->handle($teacher, $school ?? $this->school);

        return $teacher->fresh();
    }

    private function requestOf(User $teacher): SchoolJoinRequest
    {
        return SchoolJoinRequest::acrossSchools()->where('user_id', $teacher->id)->latest('id')->firstOrFail();
    }

    // --- The waiting teacher ---------------------------------------------------------

    public function test_a_waiting_teacher_only_reaches_the_waiting_screen(): void
    {
        $this->signIn($this->waitingTeacher());

        $this->get('/')->assertRedirect(route('school.waiting'));
        $this->getJson('/')->assertForbidden()->assertJson(['redirect' => route('school.waiting')]);
        $this->get('/school/waiting')->assertOk()->assertSee(__('schools.join.waiting', ['school' => 'Kamukunji Junior School']));
        $this->get('/school/choose')->assertRedirect(route('school.waiting'));
        $this->get('/terms')->assertOk();
        $this->post('/logout')->assertRedirect(route('login'));
    }

    public function test_a_waiting_teacher_sees_no_school_data(): void
    {
        SchoolNote::createTable();
        app(CurrentSchool::class)->runFor($this->school, fn () => SchoolNote::create(['body' => 'Staff secret']));
        // Test-only page named like an allowed page, so the approval check lets it through and we can
        // prove the second guard: SetCurrentSchool never sets the school for a waiting teacher.
        Route::middleware('web')->get('/_test/allowed-notes', fn () => SchoolNote::query()->pluck('body')->implode(','))->name('school.waiting');

        $this->signIn($this->waitingTeacher());

        $this->get('/_test/allowed-notes')->assertOk()->assertDontSeeText('Staff secret');
    }

    public function test_waiting_teachers_are_not_counted_as_colleagues(): void
    {
        $this->waitingTeacher();

        $this->assertSame(1, app(CountColleagues::class)->handle($this->school));
    }

    // --- The school admin ------------------------------------------------------------

    public function test_the_school_admin_sees_the_card_and_the_list(): void
    {
        $this->waitingTeacher();
        $this->signIn($this->admin);

        $this->get('/')->assertOk()->assertSee(trans_choice('schools.join.admin_card', 1, ['count' => 1]));
        $this->get('/school/join-requests')
            ->assertOk()
            ->assertSee('Amina Wanjiru')
            ->assertSee(__('schools.join.tsc', ['number' => '123456']))
            ->assertSee('href="tel:', false);
    }

    public function test_approving_lets_the_teacher_straight_in(): void
    {
        $teacher = $this->waitingTeacher();
        $this->signIn($this->admin);

        $this->postJson(route('school.join-requests.approve', $this->requestOf($teacher)->id))
            ->assertOk()
            ->assertJson(['redirect' => route('school.join-requests')]);

        $this->assertFalse($teacher->fresh()->awaiting_approval);
        $this->assertSame(JoinRequestStatus::Approved, $this->requestOf($teacher)->status);
        $this->assertSame(1, AuditLog::query()->where('action', 'school.join_approved')->where('actor_id', $this->admin->id)->count());

        $this->app['auth']->forgetGuards();
        $this->signIn($teacher->fresh());
        $this->get('/')->assertOk()->assertSee(__('schools.join.approved_card', ['school' => 'Kamukunji Junior School']));
        $this->assertSame(2, app(CountColleagues::class)->handle($this->school));
    }

    public function test_declining_needs_a_reason_the_teacher_sees(): void
    {
        $teacher = $this->waitingTeacher();
        $this->signIn($this->admin);

        $this->postJson(route('school.join-requests.decline', $this->requestOf($teacher)->id), ['reason' => ''])->assertJsonValidationErrors('reason');
        $this->postJson(route('school.join-requests.decline', $this->requestOf($teacher)->id), ['reason' => 'You do not teach here'])->assertOk();

        $this->assertTrue($teacher->fresh()->awaiting_approval);
        $this->assertSame('You do not teach here', $this->requestOf($teacher)->decision_reason);

        $this->app['auth']->forgetGuards();
        $this->signIn($teacher->fresh());
        $this->get('/school/waiting')
            ->assertSee(__('schools.join.declined', ['school' => 'Kamukunji Junior School', 'reason' => 'You do not teach here']))
            ->assertSee(route('school.choose'));
    }

    public function test_a_decided_request_cannot_be_decided_again(): void
    {
        $teacher = $this->waitingTeacher();
        $this->signIn($this->admin);
        $this->postJson(route('school.join-requests.approve', $this->requestOf($teacher)->id))->assertOk();

        $this->postJson(route('school.join-requests.decline', $this->requestOf($teacher)->id), ['reason' => 'x'])->assertForbidden();
    }

    public function test_another_schools_request_answers_404(): void
    {
        $otherSchool = School::factory()->claimed()->create();
        $teacher = $this->waitingTeacher($otherSchool);
        $this->signIn($this->admin);

        $this->postJson(route('school.join-requests.approve', $this->requestOf($teacher)->id))->assertNotFound();
        $this->get('/school/join-requests')->assertDontSee($teacher->name);
        $this->assertTrue($teacher->fresh()->awaiting_approval);
    }

    public function test_teachers_and_the_super_admin_cannot_approve(): void
    {
        $teacher = $this->waitingTeacher();
        $requestId = $this->requestOf($teacher)->id;

        $this->signIn($this->userWithRole(Role::Teacher, ['school_id' => $this->school->id]));
        $this->get('/school/join-requests')->assertForbidden();
        $this->postJson(route('school.join-requests.approve', $requestId))->assertForbidden();

        $this->app['auth']->forgetGuards();
        $this->signInAsSuperAdmin();
        $this->postJson(route('school.join-requests.approve', $requestId))->assertForbidden();

        $this->assertTrue($teacher->fresh()->awaiting_approval);
    }

    // --- Choosing another school -------------------------------------------------------

    private function declined(): User
    {
        $teacher = $this->waitingTeacher();
        $request = $this->requestOf($teacher);
        $request->forceFill(['status' => JoinRequestStatus::Declined, 'decision_reason' => 'No'])->save();

        return $teacher->fresh();
    }

    public function test_a_declined_teacher_can_join_a_teacher_mode_school_straight_away(): void
    {
        $open = School::factory()->create(['name' => 'Moi Avenue JS', 'county' => 'Nairobi City']);
        $teacher = $this->declined();
        $this->signIn($teacher);

        $this->get('/school/choose?county=Nairobi+City&q=moi')->assertOk()->assertSee('Moi Avenue JS');
        $this->get('/school/choose?school='.$open->id)->assertOk()->assertSee(__('schools.join.choose_confirm', ['school' => 'Moi Avenue JS']));

        $this->postJson('/school/choose', ['school_id' => $open->id])->assertOk()->assertJson(['redirect' => route('home')]);

        $teacher->refresh();
        $this->assertSame($open->id, $teacher->school_id);
        $this->assertFalse($teacher->awaiting_approval);
        $this->get('/')->assertOk();
    }

    public function test_a_declined_teacher_can_ask_to_join_another_claimed_school(): void
    {
        $otherClaimed = School::factory()->claimed()->create();
        $teacher = $this->declined();
        $this->signIn($teacher);

        $this->postJson('/school/choose', ['school_id' => $otherClaimed->id])->assertOk()->assertJson(['redirect' => route('school.waiting')]);

        $teacher->refresh();
        $this->assertSame($otherClaimed->id, $teacher->school_id);
        $this->assertTrue($teacher->awaiting_approval);
        $this->assertSame(JoinRequestStatus::Pending, $this->requestOf($teacher)->status);
    }

    public function test_only_a_declined_teacher_can_choose_another_school(): void
    {
        $open = School::factory()->create();
        $this->signIn($this->waitingTeacher());

        $this->postJson('/school/choose', ['school_id' => $open->id])->assertForbidden();

        $this->app['auth']->forgetGuards();
        $this->signInAsTeacher();
        $this->postJson('/school/choose', ['school_id' => $open->id])->assertForbidden();
    }
}
