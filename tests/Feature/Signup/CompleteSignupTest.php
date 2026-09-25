<?php

// tests/Feature/Signup/CompleteSignupTest.php

namespace Tests\Feature\Signup;

use App\Enums\Role;
use App\Enums\SchoolPlan;
use App\Enums\SchoolStatus;
use App\Http\Controllers\SignupController;
use App\Models\AuditLog;
use App\Models\PendingSignup;
use App\Models\School;
use App\Models\SchoolJoinRequest;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\Support\CreatesPendingSignups;
use Tests\TestCase;

class CompleteSignupTest extends TestCase
{
    use CreatesPendingSignups;

    protected function setUp(): void
    {
        parent::setUp();

        $this->syncPermissions();
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function newSchool(array $overrides = []): array
    {
        return [
            'name' => 'Kamukunji Junior School',
            'county' => 'Nairobi City',
            'sub_county' => 'Kamukunji',
            'type' => 'public',
            'knec_code' => '',
            ...$overrides,
        ];
    }

    private function assertSignedUpTeacherIn(School $school): User
    {
        $user = User::query()->where('phone', '+254712345678')->sole();

        $this->assertAuthenticatedAs($user);
        $this->assertSame($school->id, $user->school_id);
        $this->assertSame([Role::Teacher->value], $user->getRoleNames()->all());
        $this->assertSame('Amina Wanjiru', $user->name);
        $this->assertSame('123456', $user->tsc_number);
        $this->assertNotNull($user->phone_verified_at);
        $this->assertTrue(Hash::check('secret-pass-1', $user->password));
        $this->assertTrue($user->is_active);
        $this->assertNull($user->email);
        $this->assertSame(0, PendingSignup::query()->count());
        $this->assertNull(session(SignupController::SESSION_KEY));

        return $user;
    }

    // --- Joining ------------------------------------------------------------

    public function test_joining_a_school_creates_the_teacher_and_signs_them_in(): void
    {
        $school = School::factory()->create();
        $this->pendingSignupInSession();

        $this->postJson('/signup/school/join', ['school_id' => $school->id])
            ->assertOk()
            ->assertJson(['redirect' => route('home')]);

        $this->assertSignedUpTeacherIn($school);
        $this->get('/')->assertOk()->assertSee(__('signup.welcome', ['name' => 'Amina Wanjiru']));
        $this->assertSame(['school' => 'joined'], AuditLog::query()->where('action', 'user.signed_up')->sole()->details);
    }

    public function test_the_new_teacher_stays_signed_in(): void
    {
        $school = School::factory()->create();
        $this->pendingSignupInSession();

        $this->post('/signup/school/join', ['school_id' => $school->id])
            ->assertCookie(auth()->guard('web')->getRecallerName());
    }

    public function test_the_confirm_screen_shows_the_school_and_its_colleagues(): void
    {
        $school = School::factory()->create(['name' => 'Kamukunji Junior School', 'county' => 'Nairobi City', 'sub_county' => 'Kamukunji']);
        User::factory()->count(2)->create(['school_id' => $school->id]);
        $this->pendingSignupInSession();

        $this->get(route('signup.school.confirm', $school))
            ->assertOk()
            ->assertSee(__('signup.confirm_title', ['school' => 'Kamukunji Junior School']))
            ->assertSee('Kamukunji · Nairobi City')
            ->assertSee(trans_choice('signup.confirm_colleagues', 2, ['count' => 2]))
            ->assertSee(__('signup.confirm_yes'));
    }

    public function test_the_confirm_screen_says_when_you_are_the_first(): void
    {
        $school = School::factory()->create();
        $this->pendingSignupInSession();

        $this->get(route('signup.school.confirm', $school))->assertSee(trans_choice('signup.confirm_colleagues', 0));
    }

    public function test_the_confirm_screen_needs_a_verified_signup_and_hides_suspended_schools(): void
    {
        $school = School::factory()->create();
        $suspended = School::factory()->suspended()->create();

        $this->get(route('signup.school.confirm', $school))->assertRedirect(route('signup'));

        $this->pendingSignupInSession();
        $this->get(route('signup.school.confirm', $suspended))->assertNotFound();
    }

    public function test_joining_a_claimed_school_is_instant_but_unconfirmed(): void
    {
        $school = School::factory()->claimed()->create(['name' => 'Kamukunji Junior School']);
        $this->pendingSignupInSession();

        $this->get(route('signup.school.confirm', $school))
            ->assertOk()
            ->assertSee(__('signup.school_managed'))
            ->assertSee(__('signup.ask_to_join'));

        $this->postJson('/signup/school/join', ['school_id' => $school->id])->assertOk()->assertJson(['redirect' => route('home')]);

        $user = User::query()->where('phone', '+254712345678')->sole();
        $this->assertAuthenticatedAs($user);
        $this->assertSame($school->id, $user->school_id);
        $this->assertTrue($user->awaiting_approval);
        $this->assertSame(1, SchoolJoinRequest::acrossSchools()->where('user_id', $user->id)->where('status', 'pending')->count());
        $this->get('/')->assertOk()->assertSee(__('schools.join.unconfirmed_notice'));
    }

    public function test_a_personal_workspace_cannot_be_joined_from_signup(): void
    {
        $workspace = School::factory()->create(['is_personal' => true]);
        $this->pendingSignupInSession();

        $this->get(route('signup.school.confirm', $workspace))->assertNotFound();
        $this->postJson('/signup/school/join', ['school_id' => $workspace->id])->assertJsonValidationErrors('school_id');
    }

    public function test_a_suspended_school_cannot_be_joined(): void
    {
        $school = School::factory()->suspended()->create();
        $this->pendingSignupInSession();

        $this->postJson('/signup/school/join', ['school_id' => $school->id])->assertJsonValidationErrors('school_id');

        $this->assertSame(0, User::query()->count());
    }

    // --- Adding a school ----------------------------------------------------------

    public function test_adding_a_school_creates_it_in_teacher_mode_and_signs_the_teacher_in(): void
    {
        $this->pendingSignupInSession();

        $this->postJson('/signup/school/create', $this->newSchool(['knec_code' => 'ab123']))
            ->assertOk()
            ->assertJson(['redirect' => route('home')]);

        $school = School::query()->sole();
        $this->assertSame('Kamukunji Junior School', $school->name);
        $this->assertSame('kamukunji', $school->name_normalized);
        $this->assertSame('AB123', $school->knec_code);
        $this->assertSame(SchoolStatus::TeacherMode, $school->status);
        $this->assertSame(SchoolPlan::None, $school->plan);

        $user = $this->assertSignedUpTeacherIn($school);
        $this->assertSame($user->id, $school->created_by);
        $this->assertSame(1, AuditLog::query()->where('action', 'school.created')->where('actor_id', $user->id)->count());
    }

    public function test_the_same_name_in_the_same_county_is_blocked(): void
    {
        $existing = School::factory()->create(['name' => 'Kamukunji Junior School', 'county' => 'Nairobi City']);
        $this->pendingSignupInSession();

        $this->postJson('/signup/school/create', $this->newSchool(['name' => 'kamukunji J.S.']))
            ->assertOk()
            ->assertJson(['message' => __('signup.school_exists'), 'redirect' => route('signup.school.create')]);

        $this->assertSame(1, School::query()->count());
        $this->assertSame(0, User::query()->count());

        // Even when "confirmed", an exact match can't be added.
        $this->postJson('/signup/school/create', [...$this->newSchool(['name' => 'kamukunji J.S.']), 'confirm_new' => '1'])
            ->assertJson(['message' => __('signup.school_exists')]);
        $this->assertSame(1, School::query()->count());

        $this->get('/signup/school/new')->assertOk()->assertSee($existing->name);
    }

    public function test_a_close_name_asks_first_and_keeps_what_was_typed(): void
    {
        School::factory()->create(['name' => 'Kamukunji Junior School', 'county' => 'Nairobi City']);
        $this->pendingSignupInSession();

        $this->postJson('/signup/school/create', $this->newSchool(['name' => 'Kamukunjj Junior School', 'sub_county' => 'Eastleigh']))
            ->assertJson(['message' => __('signup.school_similar'), 'redirect' => route('signup.school.create')]);

        $this->assertSame(1, School::query()->count());
        $this->get('/signup/school/new')
            ->assertOk()
            ->assertSee(__('signup.school_similar_intro'))
            ->assertSee('Kamukunji Junior School')
            ->assertSee('value="Kamukunjj Junior School"', false)
            ->assertSee('value="Eastleigh"', false)
            ->assertSee('name="confirm_new"', false);
    }

    public function test_a_close_name_can_be_added_after_confirming(): void
    {
        School::factory()->create(['name' => 'Kamukunji Junior School', 'county' => 'Nairobi City']);
        $this->pendingSignupInSession();

        $this->postJson('/signup/school/create', [...$this->newSchool(['name' => 'Kamukunjj Junior School']), 'confirm_new' => '1'])
            ->assertJson(['redirect' => route('home')]);

        $this->assertSame(2, School::query()->count());
    }

    public function test_the_same_name_in_another_county_is_allowed(): void
    {
        School::factory()->create(['name' => 'Kamukunji Junior School', 'county' => 'Kiambu']);
        $this->pendingSignupInSession();

        $this->postJson('/signup/school/create', $this->newSchool())->assertJson(['redirect' => route('home')]);

        $this->assertSame(2, School::query()->count());
    }

    public function test_a_knec_code_already_in_use_is_blocked(): void
    {
        School::factory()->create(['county' => 'Kiambu', 'knec_code' => 'AB123']);
        $this->pendingSignupInSession();

        $this->postJson('/signup/school/create', $this->newSchool(['knec_code' => 'AB123']))
            ->assertJsonValidationErrors(['knec_code' => __('signup.knec_code_taken')]);
    }

    public function test_type_and_county_are_required_and_checked(): void
    {
        $this->pendingSignupInSession();

        $this->postJson('/signup/school/create', $this->newSchool(['type' => '', 'county' => 'Atlantis']))
            ->assertJsonValidationErrors(['type', 'county']);
    }

    public function test_a_request_cannot_set_status_plan_or_creator(): void
    {
        $other = User::factory()->create();
        $this->pendingSignupInSession();

        $this->postJson('/signup/school/create', [
            ...$this->newSchool(),
            'status' => 'claimed',
            'plan' => 'school',
            'created_by' => $other->id,
        ])->assertOk();

        $school = School::query()->where('name', 'Kamukunji Junior School')->sole();
        $this->assertSame(SchoolStatus::TeacherMode, $school->status);
        $this->assertSame(SchoolPlan::None, $school->plan);
        $this->assertNotSame($other->id, $school->created_by);
    }

    // --- Guards -------------------------------------------------------------------

    public function test_an_unverified_signup_cannot_finish(): void
    {
        $school = School::factory()->create();
        $this->pendingSignupInSession(verified: false);

        $this->postJson('/signup/school/join', ['school_id' => $school->id])->assertJson(['redirect' => route('signup')]);

        $this->assertSame(0, User::query()->count());
    }

    public function test_an_expired_signup_cannot_finish(): void
    {
        $school = School::factory()->create();
        $this->pendingSignupInSession(attributes: ['expires_at' => now()->subMinute()]);

        $this->postJson('/signup/school/join', ['school_id' => $school->id])->assertJson(['redirect' => route('signup')]);

        $this->assertSame(0, User::query()->count());
    }

    public function test_a_phone_taken_in_the_meantime_is_refused(): void
    {
        $school = School::factory()->create();
        $this->pendingSignupInSession();
        User::factory()->create(['phone' => '+254712345678']);

        $this->postJson('/signup/school/join', ['school_id' => $school->id])
            ->assertJsonValidationErrors(['school_id' => __('signup.phone_taken')]);

        $this->assertSame(1, User::query()->count());
    }

    public function test_the_whole_signup_works_end_to_end(): void
    {
        $sms = $this->fakeSms();

        $this->postJson('/signup', ['name' => 'Amina Wanjiru', 'phone' => '0712 345 678', 'tsc_number' => '123456', 'password' => 'secret-pass-1', 'accept_legal' => '1'])->assertOk();
        $this->postJson('/signup/verify', ['code' => $sms->lastCode()])->assertJson(['redirect' => route('signup.school')]);
        $this->postJson('/signup/school/create', $this->newSchool())->assertJson(['redirect' => route('home')]);

        $this->assertSignedUpTeacherIn(School::query()->sole());
        $this->get('/')->assertOk();
    }
}
