<?php

// tests/Feature/Security/CrossSchoolAccessTest.php

namespace Tests\Feature\Security;

use App\Enums\Role;
use App\Models\School;
use App\Models\User;
use App\Support\CurrentSchool;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Tests\Fixtures\SchoolNote;
use Tests\TestCase;

/**
 * Another school's data answers 404 through real web requests.
 * The routes here exist only inside this test; real school pages arrive in Sprint 0.5.
 */
class CrossSchoolAccessTest extends TestCase
{
    private School $schoolA;

    private School $schoolB;

    protected function setUp(): void
    {
        parent::setUp();

        SchoolNote::createTable();

        // Claimed schools: confirmed members see the whole school, so this tests the school boundary.
        // "Own records only" (teacher-mode schools, workspaces, unconfirmed members) has its own tests.
        $this->schoolA = School::factory()->claimed()->create();
        $this->schoolB = School::factory()->claimed()->create();

        Route::middleware(['web', 'auth'])->group(function () {
            // Route model binding goes through the school filter, like every future school page.
            Route::get('/_test/notes/{note}', fn (SchoolNote $note) => $note->body);

            Route::get('/_test/users/{user}', function (User $user) {
                Gate::authorize('view', $user);

                return $user->name;
            });
        });
    }

    private function noteFor(School $school, string $body): SchoolNote
    {
        return app(CurrentSchool::class)->runFor($school, fn () => SchoolNote::create(['body' => $body]));
    }

    public function test_a_teacher_can_open_their_own_schools_record(): void
    {
        $note = $this->noteFor($this->schoolA, 'Our note');
        $this->signInAsTeacher($this->schoolA);

        $this->get("/_test/notes/{$note->id}")->assertOk()->assertSeeText('Our note');
    }

    public function test_another_schools_record_answers_404(): void
    {
        $theirNote = $this->noteFor($this->schoolB, 'Their note');
        $this->signInAsTeacher($this->schoolA);

        $this->get("/_test/notes/{$theirNote->id}")->assertNotFound()->assertDontSeeText('Their note');
    }

    public function test_a_school_admin_can_view_a_user_in_their_school(): void
    {
        $teacher = $this->userWithRole(Role::Teacher, ['school_id' => $this->schoolA->id]);
        $this->signInAsSchoolAdmin($this->schoolA);

        $this->get("/_test/users/{$teacher->id}")->assertOk()->assertSeeText($teacher->name);
    }

    public function test_a_school_admin_gets_404_for_a_user_in_another_school(): void
    {
        $otherTeacher = $this->userWithRole(Role::Teacher, ['school_id' => $this->schoolB->id]);
        $this->signInAsSchoolAdmin($this->schoolA);

        $this->get("/_test/users/{$otherTeacher->id}")->assertNotFound()->assertDontSeeText($otherTeacher->name);
    }

    public function test_the_super_admin_sees_no_school_records_without_an_explicit_bypass(): void
    {
        $note = $this->noteFor($this->schoolA, 'Our note');
        $this->signInAsSuperAdmin();

        $this->get("/_test/notes/{$note->id}")->assertNotFound();
    }
}
