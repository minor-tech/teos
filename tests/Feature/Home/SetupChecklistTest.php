<?php

// tests/Feature/Home/SetupChecklistTest.php

namespace Tests\Feature\Home;

use App\Enums\Role;
use App\Models\LearningArea;
use App\Models\School;
use App\Models\SchoolClass;
use Tests\TestCase;

class SetupChecklistTest extends TestCase
{
    private function addClass(): SchoolClass
    {
        $this->postJson('/classes', ['grade' => 7, 'stream' => 'East', 'year' => 2026])->assertOk();

        return SchoolClass::acrossSchools()->latest('id')->firstOrFail();
    }

    private function addLearner(SchoolClass $class): void
    {
        $this->postJson('/learners', [
            'class_id' => $class->id, 'admission_number' => '0457', 'first_name' => 'Amani', 'last_name' => 'Otieno', 'gender' => 'female',
        ])->assertOk();
    }

    public function test_a_new_teacher_is_led_through_classes_then_learners_until_done(): void
    {
        $this->signInAsTeacher();

        $this->get('/')->assertOk()
            ->assertSee(__('home.setup.title'))
            ->assertSee(route('classes.create'))
            ->assertDontSee(route('learners.import'));

        $class = $this->addClass();
        $this->get('/')->assertSee(__('home.setup.title'))->assertSee(route('assignments.create'))->assertSee(__('home.setup.done'));

        // Made-up learning area (the real curriculum comes only from Kelvoh's source).
        $area = new LearningArea;
        $area->forceFill(['school_id' => auth()->user()->school_id, 'grade' => 7, 'name' => 'Test Area'])->save();
        $this->postJson('/assignments', ['class_id' => $class->id, 'learning_area_ids' => [$area->id]])->assertOk();
        $this->get('/')->assertSee(__('home.setup.title'))->assertSee(route('learners.import'));

        $this->addLearner($class);
        $this->get('/')->assertSee(__('home.setup.title'))->assertSee(route('timetable.edit'));

        $this->putJson(route('timetable.days.update', 1), ['lessons' => [1 => $class->id.'-'.$area->id]])->assertOk();
        $this->get('/')->assertOk()->assertDontSee(__('home.setup.title'));
    }

    public function test_only_the_teachers_own_records_count_in_teacher_mode(): void
    {
        $school = School::factory()->create();
        $this->signInAsTeacher($school);
        $this->addLearner($this->addClass());

        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->signInAsTeacher($school);

        $this->get('/')->assertSee(__('home.setup.title'))->assertSee(route('classes.create'));
    }

    public function test_the_school_admin_sees_it_and_confirmed_teachers_do_not(): void
    {
        $school = School::factory()->claimed()->create();
        $this->signInAsSchoolAdmin($school);
        $this->get('/')->assertSee(__('home.setup.title'));

        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->signIn($this->userWithRole(Role::Teacher, ['school_id' => $school->id]));
        $this->get('/')->assertOk()->assertDontSee(__('home.setup.title'));
    }

    public function test_the_super_admin_never_sees_it(): void
    {
        $this->signInAsSuperAdmin();

        $this->followingRedirects()->get('/')->assertOk()->assertDontSee(__('home.setup.title'));
    }
}
