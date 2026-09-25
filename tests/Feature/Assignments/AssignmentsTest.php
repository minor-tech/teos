<?php

// tests/Feature/Assignments/AssignmentsTest.php

namespace Tests\Feature\Assignments;

use App\Actions\Admin\MergeSchools;
use App\Actions\Schools\RequestToJoinSchool;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\LearningArea;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Testing\TestResponse;
use Tests\Support\CreatesPendingSignups;
use Tests\TestCase;

/**
 * Learning area names here are made up; the real curriculum comes only from Kelvoh's source.
 */
class AssignmentsTest extends TestCase
{
    use CreatesPendingSignups;

    /**
     * A made-up learning area on a school's list (the signed-in user's school by default).
     */
    private function area(int $grade, string $name, ?School $school = null): LearningArea
    {
        $area = new LearningArea;
        $area->forceFill(['school_id' => $school->id ?? auth()->user()->school_id, 'grade' => $grade, 'name' => $name])->save();

        return $area;
    }

    private function switchTo(User $user): User
    {
        $this->app['auth']->forgetGuards();
        $this->flushSession();

        return $this->signIn($user->fresh());
    }

    private function addClass(array $input = []): SchoolClass
    {
        $this->postJson('/classes', ['grade' => 7, 'stream' => 'East', 'year' => 2026, ...$input])->assertOk();

        return SchoolClass::acrossSchools()->latest('id')->firstOrFail();
    }

    /**
     * @param  list<LearningArea>  $areas
     */
    private function assign(SchoolClass $class, array $areas, ?User $teacher = null): TestResponse
    {
        return $this->postJson('/assignments', array_filter([
            'class_id' => $class->id,
            'teacher_id' => $teacher?->id,
            'learning_area_ids' => array_map(fn (LearningArea $area) => $area->id, $areas),
        ], fn ($value) => $value !== null));
    }

    // --- Own classes ------------------------------------------------------------------------

    public function test_a_teacher_ticks_the_learning_areas_they_teach_in_their_class(): void
    {
        $teacher = $this->signInAsTeacher();
        $alpha = $this->area(7, 'Test Area Alpha');
        $beta = $this->area(7, 'Test Area Beta');
        $this->area(8, 'Test Area Grade Eight');
        $class = $this->addClass();

        $this->get(route('assignments.create', ['class' => $class->id]))->assertOk()
            ->assertSee('Test Area Alpha')->assertSee('Test Area Beta')->assertDontSee('Test Area Grade Eight')
            ->assertDontSee('name="teacher"', false);

        $this->assign($class, [$alpha, $beta])->assertOk()->assertJson(['redirect' => route('assignments.index')]);

        $this->assertSame([$teacher->id], TeachingAssignment::acrossSchools()->pluck('teacher_id')->unique()->values()->all());
        $this->assertSame([$teacher->id], TeachingAssignment::acrossSchools()->pluck('owner_id')->unique()->values()->all());
        $this->assertSame(1, AuditLog::query()->where('action', 'assignments.saved')->count());
        $this->get('/assignments')->assertOk()->assertSee('Grade 7 East, 2026')->assertSee('Test Area Alpha');

        // Saving again sets exactly the ticked list.
        $this->assign($class, [$beta])->assertOk();
        $this->assertSame([$beta->id], TeachingAssignment::acrossSchools()->pluck('learning_area_id')->all());
        $this->assign($class, [])->assertOk();
        $this->assertSame(0, TeachingAssignment::acrossSchools()->count());
    }

    public function test_only_learning_areas_of_the_class_grade_are_accepted(): void
    {
        $this->signInAsTeacher();
        $eight = $this->area(8, 'Test Area Grade Eight');

        $this->assign($this->addClass(), [$eight])->assertJsonValidationErrors(['learning_area_ids' => __('assignments.area_invalid', ['grade' => 'Grade 7'])]);
        $this->assertSame(0, TeachingAssignment::acrossSchools()->count());
    }

    public function test_the_page_explains_when_the_curriculum_is_not_loaded(): void
    {
        $this->signInAsTeacher();
        $class = $this->addClass();

        $this->get(route('assignments.create', ['class' => $class->id]))->assertOk()->assertSee(__('assignments.no_curriculum', ['grade' => 'Grade 7']));
    }

    public function test_a_teacher_cannot_use_a_colleagues_class_or_remove_their_assignments(): void
    {
        $school = School::factory()->create();
        $area = $this->area(7, 'Test Area', $school);
        $this->signInAsTeacher($school);
        $class = $this->addClass();
        $this->assign($class, [$area])->assertOk();
        $assignment = TeachingAssignment::acrossSchools()->sole();

        $this->switchTo($this->userWithRole(Role::Teacher, ['school_id' => $school->id]));

        $this->assign($class, [$area])->assertJsonValidationErrors(['class_id' => __('assignments.class_invalid')]);
        $this->get('/assignments')->assertDontSee('Grade 7 East');
        $this->deleteJson(route('assignments.destroy', $assignment))->assertNotFound();
    }

    public function test_removing_one_assignment(): void
    {
        $this->signInAsTeacher();
        $area = $this->area(7, 'Test Area');
        $this->assign($this->addClass(), [$area])->assertOk();

        $this->deleteJson(route('assignments.destroy', TeachingAssignment::acrossSchools()->sole()))->assertOk();

        $this->assertSame(0, TeachingAssignment::acrossSchools()->count());
        $this->assertSame(1, AuditLog::query()->where('action', 'assignment.removed')->count());
    }

    public function test_deleting_a_class_removes_its_assignments_and_logs_them(): void
    {
        $this->signInAsTeacher();
        $area = $this->area(7, 'Test Area');
        $class = $this->addClass();
        $this->assign($class, [$area])->assertOk();

        $this->deleteJson(route('classes.destroy', $class))->assertOk();

        $this->assertSame(0, TeachingAssignment::acrossSchools()->count());
        $log = AuditLog::query()->where('action', 'class.deleted')->sole();
        $this->assertSame($area->id, $log->details['removed_assignments'][0]['learning_area_id']);
    }

    // --- Claimed schools --------------------------------------------------------------------

    public function test_the_school_admin_assigns_teachers_one_per_learning_area_per_class(): void
    {
        $school = School::factory()->claimed()->create();
        $amina = $this->userWithRole(Role::Teacher, ['school_id' => $school->id, 'name' => 'Amina Wanjiru']);
        $baraka = $this->userWithRole(Role::Teacher, ['school_id' => $school->id, 'name' => 'Baraka Kiprono']);
        $alpha = $this->area(7, 'Test Area Alpha', $school);
        $beta = $this->area(7, 'Test Area Beta', $school);
        $admin = $this->signInAsSchoolAdmin($school);
        $class = $this->addClass();

        $this->get(route('assignments.create', ['class' => $class->id]))->assertOk()->assertSee('Amina Wanjiru')->assertDontSee('Test Area Alpha');
        $this->assign($class, [$alpha])->assertJsonValidationErrors('teacher_id');

        $this->assign($class, [$alpha, $beta], $amina)->assertOk();
        $this->get(route('assignments.create', ['class' => $class->id, 'teacher' => $baraka->id]))->assertSee(__('assignments.now', ['name' => 'Amina Wanjiru']));

        // Baraka takes over Beta; Amina keeps Alpha.
        $this->assign($class, [$beta], $baraka)->assertOk();
        $this->assertSame(
            [$alpha->id => $amina->id, $beta->id => $baraka->id],
            TeachingAssignment::acrossSchools()->orderBy('learning_area_id')->pluck('teacher_id', 'learning_area_id')->all(),
        );
        $this->assertSame([$admin->id], TeachingAssignment::acrossSchools()->pluck('owner_id')->unique()->values()->all());
        $this->get('/assignments')->assertSee('Amina Wanjiru')->assertSee('Baraka Kiprono');
    }

    public function test_only_confirmed_teachers_of_the_school_can_be_assigned(): void
    {
        $school = School::factory()->claimed()->create();
        $outsider = $this->userWithRole(Role::Teacher);
        $unconfirmed = $this->userWithRole(Role::Teacher, ['school_id' => $school->id]);
        app(RequestToJoinSchool::class)->handle($unconfirmed, $school);
        $area = $this->area(7, 'Test Area', $school);
        $this->signInAsSchoolAdmin($school);
        $class = $this->addClass();

        $this->assign($class, [$area], $outsider)->assertJsonValidationErrors('teacher_id');
        $this->assign($class, [$area], $unconfirmed->fresh())->assertJsonValidationErrors('teacher_id');
    }

    public function test_confirmed_teachers_see_only_what_they_teach_read_only(): void
    {
        $school = School::factory()->claimed()->create();
        $amina = $this->userWithRole(Role::Teacher, ['school_id' => $school->id]);
        $baraka = $this->userWithRole(Role::Teacher, ['school_id' => $school->id]);
        $alpha = $this->area(7, 'Test Area Alpha', $school);
        $beta = $this->area(7, 'Test Area Beta', $school);
        $this->signInAsSchoolAdmin($school);
        $east = $this->addClass();
        $west = $this->addClass(['stream' => 'West']);
        $this->assign($east, [$alpha], $amina)->assertOk();
        $this->assign($east, [$beta], $baraka)->assertOk();
        $this->assign($west, [$beta], $baraka)->assertOk();

        $this->switchTo($amina);

        $this->get('/assignments')->assertOk()
            ->assertSee('Grade 7 East')->assertSee('Test Area Alpha')
            ->assertDontSee('Test Area Beta')->assertDontSee('Grade 7 West')
            ->assertDontSee(route('assignments.create', ['class' => $east->id]));
        $this->get('/assignments/create')->assertForbidden();
        $this->assign($east, [$alpha], $amina)->assertForbidden();
        $this->deleteJson(route('assignments.destroy', TeachingAssignment::acrossSchools()->where('teacher_id', $amina->id)->sole()))->assertForbidden();
    }

    public function test_another_schools_assignment_answers_404_and_the_super_admin_has_no_page(): void
    {
        $this->signInAsTeacher();
        $area = $this->area(7, 'Test Area');
        $this->assign($this->addClass(), [$area])->assertOk();
        $assignment = TeachingAssignment::acrossSchools()->sole();

        $this->switchTo($this->userWithRole(Role::SchoolAdmin, ['school_id' => School::factory()->claimed()->create()->id]));
        $this->deleteJson(route('assignments.destroy', $assignment))->assertNotFound();

        $this->switchTo($this->userWithRole(Role::SuperAdmin));
        $this->get('/assignments')->assertForbidden();
    }

    // --- Moving and merging -----------------------------------------------------------------

    public function test_joining_your_school_takes_your_assignments(): void
    {
        $this->syncPermissions();
        $this->pendingSignupInSession();
        $this->postJson('/signup/school/own', ['county' => 'Nakuru'])->assertOk();
        $workspace = auth()->user()->school;
        $area = $this->area(7, 'Test Area', $workspace);
        $this->assign($this->addClass(), [$area])->assertOk();
        $real = School::factory()->create(['county' => 'Nakuru']);

        $this->postJson('/school/join', ['school_id' => $real->id])->assertOk();

        // The assignment now points at the real school's copy of the learning area.
        $assignment = TeachingAssignment::acrossSchools()->sole();
        $this->assertSame($real->id, $assignment->school_id);
        $this->assertSame($real->id, LearningArea::acrossSchools()->findOrFail($assignment->learning_area_id)->school_id);
        $this->get('/assignments')->assertSee('Test Area');
    }

    public function test_merging_schools_moves_assignments(): void
    {
        $keep = School::factory()->create();
        $duplicate = School::factory()->create();
        $area = $this->area(7, 'Test Area', $duplicate);
        $this->signIn($this->userWithRole(Role::Teacher, ['school_id' => $duplicate->id]));
        $this->assign($this->addClass(), [$area])->assertOk();

        app(MergeSchools::class)->handle($this->userWithRole(Role::SuperAdmin), $duplicate, $keep, 'Duplicate');

        $this->assertSame($keep->id, TeachingAssignment::acrossSchools()->sole()->school_id);
    }
}
