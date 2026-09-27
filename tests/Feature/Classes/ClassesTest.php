<?php

// tests/Feature/Classes/ClassesTest.php

namespace Tests\Feature\Classes;

use App\Actions\Admin\MergeSchools;
use App\Actions\Schools\RequestToJoinSchool;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Stream;
use Illuminate\Support\Collection;
use Illuminate\Testing\TestResponse;
use Tests\Support\CreatesPendingSignups;
use Tests\TestCase;

class ClassesTest extends TestCase
{
    use CreatesPendingSignups;

    private function add(array $input = []): TestResponse
    {
        return $this->postJson('/classes', ['grade' => 7, 'stream' => 'East', 'year' => 2026, ...$input]);
    }

    private function classes(): Collection
    {
        return SchoolClass::acrossSchools()->with('stream')->orderBy('id')->get();
    }

    // --- Teacher-mode schools: own classes -------------------------------------------------

    public function test_a_teacher_adds_their_own_class_and_is_its_class_teacher(): void
    {
        $teacher = $this->signInAsTeacher();

        $this->get('/classes')->assertOk()->assertSee(__('classes.empty'))->assertSee(route('classes.create'));
        $this->get('/classes/create')->assertOk()->assertDontSee('name="class_teacher_id"', false);

        $this->add()->assertOk()->assertJson(['redirect' => route('classes.index')]);

        $class = $this->classes()->sole();
        $this->assertSame('Grade 7 East', $class->name);
        $this->assertSame(2026, $class->year);
        $this->assertSame($teacher->id, $class->owner_id);
        $this->assertSame($teacher->id, $class->class_teacher_id);
        $this->assertSame(1, AuditLog::query()->where('action', 'class.created')->count());
        $this->get('/classes')->assertSee('Grade 7 East');
    }

    public function test_colleagues_in_teacher_mode_cannot_see_or_edit_each_others_classes(): void
    {
        $school = School::factory()->create();
        $amina = $this->signInAsTeacher($school);
        $this->add()->assertOk();
        $class = $this->classes()->sole();

        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->signInAsTeacher($school);

        $this->get('/classes')->assertDontSee('Grade 7 East');
        $this->get(route('classes.edit', $class))->assertNotFound();
        $this->deleteJson(route('classes.destroy', $class))->assertNotFound();

        // Two teachers may each have their own Grade 7 East.
        $this->add()->assertOk();
        $this->assertSame(2, $this->classes()->count());
        $this->assertSame(1, Stream::acrossSchools()->where('school_id', $school->id)->count());
        $this->assertNotNull($amina);
    }

    public function test_the_same_class_twice_for_one_teacher_is_refused(): void
    {
        $this->signInAsTeacher();
        $this->add()->assertOk();

        $this->add(['stream' => 'east'])->assertJsonValidationErrors(['grade' => __('classes.duplicate')]);
        $this->add(['stream' => ''])->assertOk();
        $this->add(['year' => 2027])->assertOk();
    }

    public function test_input_is_checked(): void
    {
        $this->signInAsTeacher();

        $this->add(['grade' => 12, 'year' => 1999, 'stream' => str_repeat('x', 51)])->assertJsonValidationErrors(['grade', 'year', 'stream']);
    }

    public function test_the_year_defaults_to_this_year_without_a_calendar(): void
    {
        $this->signInAsTeacher();

        $this->get('/classes/create')->assertSee('value="'.now()->year.'"', false);
    }

    // --- Claimed schools: school classes ---------------------------------------------------

    public function test_the_school_admin_adds_classes_and_picks_the_class_teacher(): void
    {
        $school = School::factory()->claimed()->create();
        $teacher = $this->userWithRole(Role::Teacher, ['school_id' => $school->id, 'name' => 'Amina Wanjiru']);
        $this->signInAsSchoolAdmin($school);

        $this->get('/classes/create')->assertSee('name="class_teacher_id"', false)->assertSee('Amina Wanjiru');
        $this->add(['class_teacher_id' => $teacher->id])->assertOk();

        $this->assertSame($teacher->id, $this->classes()->sole()->class_teacher_id);
        $this->add(['stream' => 'West'])->assertOk();
        $this->assertNull($this->classes()->last()->class_teacher_id);

        // The same class can't exist twice in a claimed school.
        $this->add()->assertJsonValidationErrors('grade');
    }

    public function test_the_class_teacher_must_be_a_confirmed_teacher_of_the_school(): void
    {
        $school = School::factory()->claimed()->create();
        $outsider = $this->userWithRole(Role::Teacher);
        $unconfirmed = $this->userWithRole(Role::Teacher, ['school_id' => $school->id]);
        app(RequestToJoinSchool::class)->handle($unconfirmed, $school);
        $this->signInAsSchoolAdmin($school);

        $this->add(['class_teacher_id' => $outsider->id])->assertJsonValidationErrors(['class_teacher_id' => __('classes.class_teacher_invalid')]);
        $this->add(['class_teacher_id' => $unconfirmed->id])->assertJsonValidationErrors('class_teacher_id');
    }

    public function test_confirmed_teachers_see_school_classes_but_cannot_change_them(): void
    {
        $school = School::factory()->claimed()->create();
        $this->signInAsSchoolAdmin($school);
        $this->add()->assertOk();
        $class = $this->classes()->sole();

        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->signInAsTeacher($school);

        $this->get('/classes')->assertOk()->assertSee('Grade 7 East')->assertDontSee(route('classes.create'));
        $this->add(['stream' => 'West'])->assertForbidden();
        $this->putJson(route('classes.update', $class), ['grade' => 8, 'year' => 2026])->assertForbidden();
    }

    public function test_an_unconfirmed_teacher_keeps_their_own_classes_only(): void
    {
        $school = School::factory()->claimed()->create();
        $this->signInAsSchoolAdmin($school);
        $this->add()->assertOk();

        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $teacher = $this->userWithRole(Role::Teacher, ['school_id' => $school->id]);
        app(RequestToJoinSchool::class)->handle($teacher, $school);
        $this->signIn($teacher->fresh());

        $this->get('/classes')->assertDontSee('Grade 7 East');
        $this->add(['stream' => 'West'])->assertOk();
        $this->assertSame($teacher->id, $this->classes()->last()->owner_id);
    }

    // --- Editing, deleting, cross-school -----------------------------------------------------

    public function test_editing_and_deleting_an_own_class(): void
    {
        $this->signInAsTeacher();
        $this->add()->assertOk();
        $class = $this->classes()->sole();

        $this->putJson(route('classes.update', $class), ['grade' => 8, 'stream' => 'Blue', 'year' => 2026])->assertOk();
        $this->assertSame('Grade 8 Blue', $class->fresh()->load('stream')->name);

        $this->deleteJson(route('classes.destroy', $class))->assertOk();
        $this->assertSame(0, SchoolClass::acrossSchools()->count());
        $this->assertSame(1, AuditLog::query()->where('action', 'class.deleted')->count());
    }

    public function test_another_schools_class_answers_404(): void
    {
        $this->signInAsTeacher();
        $this->add()->assertOk();
        $class = $this->classes()->sole();

        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->signInAsSchoolAdmin(School::factory()->claimed()->create());

        $this->get(route('classes.edit', $class))->assertNotFound();
    }

    public function test_the_super_admin_has_no_classes_page(): void
    {
        $this->signInAsSuperAdmin();

        $this->get('/classes')->assertForbidden();
    }

    // --- Moving and merging --------------------------------------------------------------------

    public function test_joining_your_school_takes_your_classes_and_their_streams(): void
    {
        $this->syncPermissions();
        $this->pendingSignupInSession();
        $this->postJson('/signup/school/own', ['county' => 'Nakuru'])->assertOk();
        $this->add()->assertOk();
        $real = School::factory()->create(['county' => 'Nakuru']);

        $this->postJson('/school/join', ['school_id' => $real->id])->assertOk();

        $class = $this->classes()->sole();
        $this->assertSame($real->id, $class->school_id);
        $this->assertSame($real->id, $class->stream->school_id);
        $this->assertSame('East', $class->stream->name);
    }

    public function test_merging_schools_moves_classes_and_merges_streams_by_name(): void
    {
        $keep = School::factory()->create();
        $duplicate = School::factory()->create();
        $keepTeacher = $this->userWithRole(Role::Teacher, ['school_id' => $keep->id]);
        $dupTeacher = $this->userWithRole(Role::Teacher, ['school_id' => $duplicate->id]);

        $this->signIn($keepTeacher);
        $this->add()->assertOk();
        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->signIn($dupTeacher);
        $this->add(['stream' => 'EAST'])->assertOk();
        $this->add(['stream' => 'Blue'])->assertOk();

        app(MergeSchools::class)->handle($this->userWithRole(Role::SuperAdmin), $duplicate, $keep, 'Duplicate');

        $this->assertSame([$keep->id], $this->classes()->pluck('school_id')->unique()->values()->all());
        $this->assertEqualsCanonicalizing(['East', 'Blue'], Stream::acrossSchools()->where('school_id', $keep->id)->pluck('name')->all());
        $this->assertSame(0, Stream::acrossSchools()->where('school_id', $duplicate->id)->count());
    }
}
