<?php

// tests/Feature/Tenancy/OwnRecordsOnlyTest.php

namespace Tests\Feature\Tenancy;

use App\Enums\Role;
use App\Models\School;
use App\Models\User;
use App\Support\CurrentSchool;
use Illuminate\Support\Facades\Route;
use Tests\Fixtures\SchoolNote;
use Tests\Fixtures\SchoolSetting;
use Tests\TestCase;

/**
 * "Own records only": teacher-mode schools and personal workspaces keep each teacher's records private;
 * claimed schools share them with confirmed members and school admins.
 */
class OwnRecordsOnlyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        SchoolNote::createTable();
        Route::middleware(['web', 'auth'])->get('/_test/notes', fn () => SchoolNote::query()->orderBy('id')->pluck('body')->implode('|'));
    }

    private function notesSeenBy(User $user): string
    {
        $this->app['auth']->forgetGuards();
        $this->app->forgetScopedInstances();
        $this->signIn($user);

        return (string) $this->get('/_test/notes')->assertOk()->getContent();
    }

    public function test_in_a_teacher_mode_school_each_teacher_sees_only_their_own_records(): void
    {
        $school = School::factory()->create();
        $amina = $this->userWithRole(Role::Teacher, ['school_id' => $school->id]);
        $brian = $this->userWithRole(Role::Teacher, ['school_id' => $school->id]);
        SchoolNote::make($school->id, $amina->id, 'Amina note');
        SchoolNote::make($school->id, $brian->id, 'Brian note');

        $this->assertSame('Amina note', $this->notesSeenBy($amina));
        $this->assertSame('Brian note', $this->notesSeenBy($brian));
    }

    public function test_in_a_claimed_school_confirmed_members_and_admins_see_the_school_records(): void
    {
        $school = School::factory()->claimed()->create();
        $amina = $this->userWithRole(Role::Teacher, ['school_id' => $school->id]);
        $admin = $this->userWithRole(Role::SchoolAdmin, ['school_id' => $school->id]);
        SchoolNote::make($school->id, $amina->id, 'Amina note');
        SchoolNote::make($school->id, $admin->id, 'Admin note');

        $this->assertSame('Amina note|Admin note', $this->notesSeenBy($amina));
        $this->assertSame('Amina note|Admin note', $this->notesSeenBy($admin));
    }

    public function test_shared_school_settings_are_seen_by_the_whole_school_even_in_teacher_mode(): void
    {
        SchoolSetting::createTable();
        $school = School::factory()->create();

        app(CurrentSchool::class)->runFor($school, fn () => SchoolSetting::create(['name' => 'Grade 7 East']));

        $this->assertSame(['Grade 7 East'], app(CurrentSchool::class)->runFor($school, fn () => SchoolSetting::query()->pluck('name')->all(), ownerId: 12345));
    }

    public function test_the_filter_can_be_used_directly_for_jobs(): void
    {
        $school = School::factory()->create();
        SchoolNote::make($school->id, 1, 'One');
        SchoolNote::make($school->id, 2, 'Two');

        $this->assertSame(['One'], app(CurrentSchool::class)->runFor($school, fn () => SchoolNote::query()->pluck('body')->all(), ownerId: 1));
        $this->assertSame(['One', 'Two'], app(CurrentSchool::class)->runFor($school, fn () => SchoolNote::query()->orderBy('id')->pluck('body')->all()));
    }
}
