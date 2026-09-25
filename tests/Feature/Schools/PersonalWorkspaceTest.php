<?php

// tests/Feature/Schools/PersonalWorkspaceTest.php

namespace Tests\Feature\Schools;

use App\Actions\Admin\PlatformNumbers;
use App\Enums\Role;
use App\Models\School;
use App\Models\SchoolJoinRequest;
use App\Models\User;
use Tests\Fixtures\SchoolNote;
use Tests\Support\CreatesPendingSignups;
use Tests\TestCase;

class PersonalWorkspaceTest extends TestCase
{
    use CreatesPendingSignups;

    protected function setUp(): void
    {
        parent::setUp();

        $this->syncPermissions();
        SchoolNote::createTable();
        config(['teos.teacher_records' => [SchoolNote::class]]);
    }

    private function workspaceTeacher(): User
    {
        $this->pendingSignupInSession();
        $this->postJson('/signup/school/own', ['county' => 'Nakuru'])->assertOk()->assertJson(['redirect' => route('home')]);

        return User::query()->where('phone', '+254712345678')->sole();
    }

    // --- Starting on my own ---------------------------------------------------------------

    public function test_starting_on_my_own_creates_a_private_workspace_and_signs_in(): void
    {
        $teacher = $this->workspaceTeacher();

        $workspace = $teacher->school;
        $this->assertTrue($workspace->is_personal);
        $this->assertSame("Amina's classes", $workspace->name);
        $this->assertSame('Nakuru', $workspace->county);
        $this->assertNull($workspace->type);
        $this->assertSame($teacher->id, $workspace->created_by);
        $this->assertAuthenticatedAs($teacher);
        $this->assertTrue($teacher->hasRole(Role::Teacher->value));

        $this->get('/')->assertOk()->assertSee(__('schools.workspace.card'))->assertDontSee(__('schools.claim.invite_card'));
    }

    public function test_starting_on_my_own_needs_a_county(): void
    {
        $this->pendingSignupInSession();

        $this->postJson('/signup/school/own', ['county' => ''])->assertJsonValidationErrors(['county' => __('signup.own_needs_county')]);
        $this->assertSame(0, User::query()->count());
    }

    public function test_a_workspace_is_hidden_from_search_duplicates_and_claims(): void
    {
        $teacher = $this->workspaceTeacher();
        $this->app['auth']->forgetGuards();
        $this->flushSession();

        $this->pendingSignupInSession(attributes: ['phone' => '+254722000000']);
        $this->assertSame([], $this->getJson('/signup/school/search?county=Nakuru&q=amina')->json('results'));

        $this->signIn($teacher->fresh());
        $this->get('/school/claim')->assertForbidden();
    }

    // --- Joining the real school later -----------------------------------------------------------

    public function test_joining_a_teacher_mode_school_moves_the_teacher_and_their_work(): void
    {
        $teacher = $this->workspaceTeacher();
        $workspace = $teacher->school;
        $note = SchoolNote::make($workspace->id, $teacher->id, 'My lesson plan');
        $real = School::factory()->create(['name' => 'Nakuru West JS', 'county' => 'Nakuru']);

        $this->get('/school/join?county=Nakuru&q=nakuru')->assertOk()->assertSee('Nakuru West JS');
        $this->get('/school/join?school='.$real->id)->assertSee(__('schools.join.choose_confirm', ['school' => 'Nakuru West JS']));
        $this->postJson('/school/join', ['school_id' => $real->id])->assertOk()->assertJson(['redirect' => route('home')]);

        $teacher->refresh();
        $this->assertSame($real->id, $teacher->school_id);
        $this->assertFalse($teacher->awaiting_approval);
        $this->assertSame($real->id, SchoolNote::acrossSchools()->find($note->id)->school_id);
        $this->assertSoftDeleted($workspace);
        $this->assertSame($real->id, School::withTrashed()->find($workspace->id)->merged_into_id);
    }

    public function test_joining_a_claimed_school_makes_them_an_unconfirmed_member(): void
    {
        $teacher = $this->workspaceTeacher();
        $note = SchoolNote::make($teacher->school_id, $teacher->id, 'My lesson plan');
        $claimed = School::factory()->claimed()->create(['county' => 'Nakuru']);

        $this->postJson('/school/join', ['school_id' => $claimed->id])->assertOk();

        $teacher->refresh();
        $this->assertSame($claimed->id, $teacher->school_id);
        $this->assertTrue($teacher->awaiting_approval);
        $this->assertSame(1, SchoolJoinRequest::acrossSchools()->where('user_id', $teacher->id)->where('status', 'pending')->count());
        $this->assertSame($claimed->id, SchoolNote::acrossSchools()->find($note->id)->school_id);
    }

    public function test_only_workspace_teachers_use_join_your_school(): void
    {
        $school = School::factory()->create();
        $this->signInAsTeacher();

        $this->get('/school/join')->assertRedirect(route('home'));
        $this->postJson('/school/join', ['school_id' => $school->id])->assertForbidden();
    }

    public function test_a_workspace_cannot_be_joined_as_a_school(): void
    {
        $teacher = $this->workspaceTeacher();
        $otherWorkspace = School::factory()->create(['is_personal' => true, 'county' => 'Nakuru']);

        $this->postJson('/school/join', ['school_id' => $otherWorkspace->id])->assertJsonValidationErrors('school_id');
        $this->assertSame($teacher->school_id, $teacher->fresh()->school_id);
    }

    // --- Console ---------------------------------------------------------------------------

    public function test_the_console_keeps_workspaces_apart(): void
    {
        $this->workspaceTeacher();
        School::factory()->create(['name' => 'Real School']);
        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->signInAsSuperAdmin();

        $this->get('/admin/schools')->assertSee('Real School')->assertDontSee("Amina's classes", false);
        $this->get('/admin/schools?personal=1')->assertSee('Amina&#039;s classes', false)->assertSee(__('admin.schools.personal_badge'));

        $numbers = app(PlatformNumbers::class)->handle();
        $this->assertSame(1, $numbers['schools']);
        $this->assertSame(1, $numbers['personal_workspaces']);
    }
}
