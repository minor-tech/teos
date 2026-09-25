<?php

// tests/Feature/Admin/MergeSchoolsTest.php

namespace Tests\Feature\Admin;

use App\Actions\Schools\RequestToJoinSchool;
use App\Enums\ClaimStatus;
use App\Enums\JoinRequestStatus;
use App\Enums\Role;
use App\Enums\SchoolStatus;
use App\Models\AuditLog;
use App\Models\Concerns\BelongsToSchool;
use App\Models\School;
use App\Models\SchoolClaim;
use App\Models\SchoolJoinRequest;
use App\Models\User;
use App\Support\CurrentSchool;
use App\Support\SchoolOwnedModels;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Symfony\Component\Finder\Finder;
use Tests\Support\CreatesPendingSignups;
use Tests\TestCase;

class MergeSchoolsTest extends TestCase
{
    use CreatesPendingSignups;

    private School $keep;

    private School $duplicate;

    protected function setUp(): void
    {
        parent::setUp();

        $this->keep = School::factory()->create(['name' => 'Kamukunji Junior School', 'county' => 'Nairobi City']);
        $this->duplicate = School::factory()->create(['name' => 'Kamukunjii JS', 'county' => 'Nairobi City']);
    }

    private function merge(array $data = ['reason' => 'Same school, typo in the name']): TestResponse
    {
        return $this->postJson(route('admin.schools.merge.store', [$this->duplicate, $this->keep]), $data);
    }

    private function claim(School $school, User $teacher): SchoolClaim
    {
        return app(CurrentSchool::class)->runFor($school, function () use ($teacher) {
            $claim = new SchoolClaim(['position' => 'principal']);
            $claim->forceFill(['user_id' => $teacher->id])->save();

            return $claim;
        });
    }

    // --- The basic merge -----------------------------------------------------------

    public function test_users_and_records_move_and_the_duplicate_is_removed(): void
    {
        $teachers = collect([1, 2])->map(fn () => $this->userWithRole(Role::Teacher, ['school_id' => $this->duplicate->id]));
        $claim = $this->claim($this->duplicate, $teachers[0]);
        $admin = $this->signInAsSuperAdmin();

        $this->merge()->assertOk()->assertJson(['redirect' => route('admin.schools.show', $this->keep)]);

        $this->assertTrue($teachers->every(fn (User $user) => $user->fresh()->school_id === $this->keep->id));
        $this->assertSame($this->keep->id, $claim->fresh()->school_id);
        $this->assertSame(ClaimStatus::Pending, $claim->fresh()->status);

        $this->assertSoftDeleted($this->duplicate);
        $this->assertSame($this->keep->id, School::withTrashed()->find($this->duplicate->id)->merged_into_id);

        $log = AuditLog::query()->where('action', 'school.merged')->sole();
        $this->assertSame($admin->id, $log->actor_id);
        $this->assertSame($this->keep->id, $log->subject_id);
        $this->assertSame('Same school, typo in the name', $log->details['reason']);
        $this->assertEqualsCanonicalizing($teachers->pluck('id')->all(), $log->details['moved_user_ids']);
        $this->assertSame([$claim->id], $log->details['moved_records']['SchoolClaim']);
    }

    public function test_the_merged_school_disappears_from_signup_search(): void
    {
        $this->signInAsSuperAdmin();
        $this->merge()->assertOk();
        $this->app['auth']->forgetGuards();

        $this->pendingSignupInSession();

        $results = $this->getJson('/signup/school/search?county=Nairobi+City&q=kamukunj')->json('results');
        $this->assertSame([$this->keep->id], array_column($results, 'id'));
    }

    // --- Status rules --------------------------------------------------------------

    public function test_a_claimed_duplicate_makes_the_kept_school_claimed_and_its_admins_come_along(): void
    {
        $this->duplicate->forceFill(['status' => SchoolStatus::Claimed])->save();
        $schoolAdmin = $this->userWithRole(Role::SchoolAdmin, ['school_id' => $this->duplicate->id]);
        $keepTeacher = $this->userWithRole(Role::Teacher, ['school_id' => $this->keep->id]);
        $keepClaim = $this->claim($this->keep, $keepTeacher);
        $this->signInAsSuperAdmin();

        $this->merge()->assertOk();

        $this->assertSame(SchoolStatus::Claimed, $this->keep->fresh()->status);
        $this->assertSame($this->keep->id, $schoolAdmin->fresh()->school_id);
        $this->assertTrue($this->keep->fresh()->hasSchoolAdmin());
        $this->assertSame(ClaimStatus::Rejected, $keepClaim->fresh()->status);
        $this->assertSame(__('admin.merge.claim_rejected'), $keepClaim->fresh()->decision_reason);
    }

    public function test_waiting_teachers_keep_waiting_when_the_kept_school_is_claimed(): void
    {
        $this->duplicate->forceFill(['status' => SchoolStatus::Claimed])->save();
        $this->keep->forceFill(['status' => SchoolStatus::Claimed])->save();
        $waiting = $this->userWithRole(Role::Teacher, ['school_id' => $this->duplicate->id]);
        app(RequestToJoinSchool::class)->handle($waiting, $this->duplicate);
        $this->signInAsSuperAdmin();

        $this->merge()->assertOk();

        $waiting->refresh();
        $this->assertSame($this->keep->id, $waiting->school_id);
        $this->assertTrue($waiting->awaiting_approval);
        $this->assertSame($this->keep->id, SchoolJoinRequest::acrossSchools()->where('user_id', $waiting->id)->sole()->school_id);
    }

    public function test_waiting_teachers_become_members_when_nobody_can_approve_them(): void
    {
        // A duplicate in teacher mode can still hold a waiting teacher from before it was unclaimed.
        $waiting = $this->userWithRole(Role::Teacher, ['school_id' => $this->duplicate->id]);
        app(RequestToJoinSchool::class)->handle($waiting, $this->duplicate);
        $this->signInAsSuperAdmin();

        $this->merge()->assertOk();

        $this->assertFalse($waiting->fresh()->awaiting_approval);
        $this->assertSame(JoinRequestStatus::Approved, SchoolJoinRequest::acrossSchools()->where('user_id', $waiting->id)->sole()->status);
    }

    // --- KNEC codes --------------------------------------------------------------------

    public function test_a_knec_code_is_copied_when_only_the_duplicate_has_one(): void
    {
        $this->duplicate->forceFill(['knec_code' => 'AB123'])->save();
        $this->signInAsSuperAdmin();

        $this->merge()->assertOk();

        $this->assertSame('AB123', $this->keep->fresh()->knec_code);
    }

    public function test_different_knec_codes_keep_the_kept_schools_and_record_the_other(): void
    {
        $this->duplicate->forceFill(['knec_code' => 'AB123'])->save();
        $this->keep->forceFill(['knec_code' => 'ZZ999'])->save();
        $this->signInAsSuperAdmin();

        $this->get(route('admin.schools.merge', [$this->duplicate, $this->keep]))
            ->assertSee(__('admin.merge.warn_knec', ['from' => 'AB123', 'into' => 'ZZ999']));
        $this->merge()->assertOk();

        $this->assertSame('ZZ999', $this->keep->fresh()->knec_code);
        $this->assertSame('AB123', AuditLog::query()->where('action', 'school.merged')->sole()->details['discarded_knec_code']);
    }

    // --- Refusals ------------------------------------------------------------------------

    public function test_a_suspended_school_or_the_same_school_cannot_be_merged(): void
    {
        $this->signInAsSuperAdmin();

        $this->postJson(route('admin.schools.merge.store', [$this->keep, $this->keep]), ['reason' => 'x'])
            ->assertJsonValidationErrors(['reason' => __('admin.merge.same_school')]);

        $this->duplicate->forceFill(['status' => SchoolStatus::Suspended])->save();
        $this->get(route('admin.schools.merge', [$this->duplicate, $this->keep]))->assertSee(__('admin.merge.suspended'))->assertDontSee(__('admin.merge.confirm'));
        $this->merge()->assertJsonValidationErrors(['reason' => __('admin.merge.suspended')]);

        $this->assertNotSoftDeleted($this->duplicate);
    }

    public function test_the_reason_is_required(): void
    {
        $this->signInAsSuperAdmin();

        $this->merge(['reason' => ''])->assertJsonValidationErrors('reason');

        $this->assertNotSoftDeleted($this->duplicate);
    }

    public function test_only_the_super_admin_can_merge(): void
    {
        foreach ([Role::Teacher, Role::SchoolAdmin] as $role) {
            $this->app['auth']->forgetGuards();
            $this->signIn($this->userWithRole($role, ['school_id' => $this->keep->id]));

            $this->get(route('admin.schools.merge', [$this->duplicate, $this->keep]))->assertForbidden();
            $this->merge()->assertForbidden();
        }

        $this->assertNotSoftDeleted($this->duplicate);
    }

    public function test_a_missing_school_answers_404(): void
    {
        $this->signInAsSuperAdmin();

        $this->get(route('admin.schools.merge', [999999, $this->keep->id]))->assertNotFound();
    }

    // --- Preview and finding duplicates ------------------------------------------------

    public function test_the_preview_shows_what_moves_and_warnings(): void
    {
        $other = School::factory()->create(['name' => 'Far Away JS', 'county' => 'Kisumu']);
        $this->userWithRole(Role::Teacher, ['school_id' => $other->id]);
        $this->signInAsSuperAdmin();

        $this->get(route('admin.schools.merge', [$other, $this->keep]))
            ->assertOk()
            ->assertSee(trans_choice('admin.merge.teachers', 1, ['count' => 1]))
            ->assertSee(__('admin.merge.warn_county', ['from' => 'Kisumu', 'into' => 'Nairobi City']))
            ->assertSee(__('admin.merge.confirm'));
    }

    public function test_the_school_page_lists_similar_schools_with_a_merge_link(): void
    {
        School::factory()->create(['name' => 'Moi Avenue JS', 'county' => 'Nairobi City']);
        $this->signInAsSuperAdmin();

        $this->get(route('admin.schools.show', $this->keep))
            ->assertOk()
            ->assertSee(__('admin.merge.similar_title'))
            ->assertSee('Kamukunjii JS')
            ->assertSee(route('admin.schools.merge', [$this->duplicate, $this->keep]))
            ->assertDontSee('Moi Avenue JS');
    }

    // --- Nothing is left behind -----------------------------------------------------------

    public function test_every_school_owned_model_is_in_the_merge_list(): void
    {
        $missing = [];

        foreach (Finder::create()->files()->in(app_path('Models'))->name('*.php') as $file) {
            $class = 'App\\Models\\'.Str::of($file->getRelativePathname())->replace(['/', '\\'], '\\')->beforeLast('.php');

            if (class_exists($class) && is_subclass_of($class, Model::class)
                && in_array(BelongsToSchool::class, class_uses_recursive($class), true)
                && ! in_array($class, SchoolOwnedModels::all(), true)) {
                $missing[] = $class;
            }
        }

        $this->assertSame([], $missing, 'Add these school-owned models to App\Support\SchoolOwnedModels so merges move them: '.implode(', ', $missing));
    }
}
