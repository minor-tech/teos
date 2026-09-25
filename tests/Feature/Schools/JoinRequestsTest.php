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
use Illuminate\Support\Facades\Route;
use Tests\Fixtures\SchoolNote;
use Tests\TestCase;

/**
 * Claimed schools: teachers join instantly as unconfirmed members (own records only);
 * the school admin confirms them or removes them to a personal workspace.
 */
class JoinRequestsTest extends TestCase
{
    private School $school;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        SchoolNote::createTable();
        config(['teos.teacher_records' => [SchoolNote::class]]);

        $this->school = School::factory()->claimed()->create(['name' => 'Kamukunji Junior School', 'county' => 'Nairobi City']);
        $this->admin = $this->userWithRole(Role::SchoolAdmin, ['school_id' => $this->school->id]);
    }

    private function unconfirmedTeacher(?School $school = null, string $name = 'Amina Wanjiru'): User
    {
        $teacher = $this->userWithRole(Role::Teacher, ['school_id' => ($school ?? $this->school)->id, 'name' => $name, 'tsc_number' => '123456']);
        app(RequestToJoinSchool::class)->handle($teacher, $school ?? $this->school);

        return $teacher->fresh();
    }

    private function requestOf(User $teacher): SchoolJoinRequest
    {
        return SchoolJoinRequest::acrossSchools()->where('user_id', $teacher->id)->latest('id')->firstOrFail();
    }

    // --- The unconfirmed teacher --------------------------------------------------------

    public function test_an_unconfirmed_teacher_uses_teos_but_sees_only_their_own_records(): void
    {
        $teacher = $this->unconfirmedTeacher();
        SchoolNote::make($this->school->id, $this->admin->id, 'Staff secret');
        SchoolNote::make($this->school->id, $teacher->id, 'My lesson plan');
        $this->signIn($teacher);

        $this->get('/')->assertOk()->assertSee(__('schools.join.unconfirmed_notice'));
        $this->assertSame(['My lesson plan'], $this->visibleNotes());
    }

    public function test_once_confirmed_they_see_the_school_records(): void
    {
        $teacher = $this->unconfirmedTeacher();
        SchoolNote::make($this->school->id, $this->admin->id, 'Staff secret');
        $this->signIn($this->admin);
        $this->postJson(route('school.join-requests.approve', $this->requestOf($teacher)->id))->assertOk();

        $this->app['auth']->forgetGuards();
        $this->signIn($teacher->fresh());

        $this->assertSame(['Staff secret'], $this->visibleNotes());
        $this->get('/')->assertDontSee(__('schools.join.unconfirmed_notice'));
    }

    public function test_unconfirmed_teachers_are_not_counted_as_colleagues(): void
    {
        $this->unconfirmedTeacher();

        $this->assertSame(1, app(CountColleagues::class)->handle($this->school));
    }

    // --- The school admin ---------------------------------------------------------------

    public function test_the_school_admin_sees_the_card_and_the_list(): void
    {
        $this->unconfirmedTeacher();
        $this->signIn($this->admin);

        $this->get('/')->assertOk()->assertSee(trans_choice('schools.join.admin_card', 1, ['count' => 1]));
        $this->get('/school/join-requests')
            ->assertOk()
            ->assertSee('Amina Wanjiru')
            ->assertSee(__('schools.join.approve'))
            ->assertSee(__('schools.join.decline'));
    }

    public function test_confirming_is_audited(): void
    {
        $teacher = $this->unconfirmedTeacher();
        $this->signIn($this->admin);

        $this->postJson(route('school.join-requests.approve', $this->requestOf($teacher)->id))->assertOk();

        $this->assertFalse($teacher->fresh()->awaiting_approval);
        $this->assertSame(JoinRequestStatus::Approved, $this->requestOf($teacher)->status);
        $this->assertSame(1, AuditLog::query()->where('action', 'school.join_approved')->where('actor_id', $this->admin->id)->count());
    }

    public function test_removing_moves_the_teacher_and_only_their_records_to_a_workspace(): void
    {
        $teacher = $this->unconfirmedTeacher();
        $mine = SchoolNote::make($this->school->id, $teacher->id, 'My lesson plan');
        $theirs = SchoolNote::make($this->school->id, $this->admin->id, 'Staff secret');
        $this->signIn($this->admin);

        $this->postJson(route('school.join-requests.decline', $this->requestOf($teacher)->id), ['reason' => ''])->assertJsonValidationErrors('reason');
        $this->postJson(route('school.join-requests.decline', $this->requestOf($teacher)->id), ['reason' => 'You do not teach here'])->assertOk();

        $teacher->refresh();
        $workspace = $teacher->school;
        $this->assertTrue($workspace->is_personal);
        $this->assertSame('Nairobi City', $workspace->county);
        $this->assertFalse($teacher->awaiting_approval);
        $this->assertSame($workspace->id, SchoolNote::acrossSchools()->find($mine->id)->school_id);
        $this->assertSame($this->school->id, SchoolNote::acrossSchools()->find($theirs->id)->school_id);

        $this->app['auth']->forgetGuards();
        $this->signIn($teacher);
        $this->get('/')
            ->assertSee(__('schools.join.removed_notice', ['school' => 'Kamukunji Junior School', 'reason' => 'You do not teach here']))
            ->assertSee(route('school.join'));
    }

    public function test_a_decided_request_cannot_be_decided_again(): void
    {
        $teacher = $this->unconfirmedTeacher();
        $this->signIn($this->admin);
        $this->postJson(route('school.join-requests.approve', $this->requestOf($teacher)->id))->assertOk();

        $this->postJson(route('school.join-requests.decline', $this->requestOf($teacher)->id), ['reason' => 'x'])->assertForbidden();
    }

    public function test_another_schools_request_answers_404(): void
    {
        $otherSchool = School::factory()->claimed()->create();
        $teacher = $this->unconfirmedTeacher($otherSchool);
        $this->signIn($this->admin);

        $this->postJson(route('school.join-requests.approve', $this->requestOf($teacher)->id))->assertNotFound();
        $this->get('/school/join-requests')->assertDontSee($teacher->name);
        $this->assertTrue($teacher->fresh()->awaiting_approval);
    }

    public function test_teachers_and_the_super_admin_cannot_confirm(): void
    {
        $teacher = $this->unconfirmedTeacher();
        $requestId = $this->requestOf($teacher)->id;

        $this->signIn($this->userWithRole(Role::Teacher, ['school_id' => $this->school->id]));
        $this->get('/school/join-requests')->assertForbidden();
        $this->postJson(route('school.join-requests.approve', $requestId))->assertForbidden();

        $this->app['auth']->forgetGuards();
        $this->signInAsSuperAdmin();
        $this->postJson(route('school.join-requests.approve', $requestId))->assertForbidden();

        $this->assertTrue($teacher->fresh()->awaiting_approval);
    }

    /**
     * @return list<string>
     */
    private function visibleNotes(): array
    {
        Route::middleware(['web', 'auth'])->get('/_test/notes', fn () => SchoolNote::query()->orderBy('id')->pluck('body')->implode('|'));

        $body = (string) $this->get('/_test/notes')->assertOk()->getContent();

        return $body === '' ? [] : explode('|', $body);
    }
}
