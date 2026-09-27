<?php

// tests/Feature/Classes/GradesTest.php

namespace Tests\Feature\Classes;

use App\Enums\Grade;
use App\Enums\Level;
use App\Enums\Role;
use App\Models\School;
use App\Models\SchoolClass;
use App\Support\Assessment\LevelScale;
use App\Support\SchoolGrades;
use App\Support\TeacherGrades;
use Tests\TestCase;

class GradesTest extends TestCase
{
    public function test_grades_run_from_pp1_to_grade_9_in_order(): void
    {
        $this->assertSame(['PP1', 'PP2', 'Grade 1', 'Grade 9'], [Grade::PP1->label(), Grade::PP2->label(), Grade::One->label(), Grade::Nine->label()]);
        $this->assertSame(Grade::One, Grade::PP2->next());
        $this->assertNull(Grade::Nine->next());
        $this->assertSame(Grade::PP1, Grade::parse('pp 1'));
        $this->assertSame(Grade::Seven, Grade::parse('Grade 7'));
        $this->assertNull(Grade::parse('Form 1'));
    }

    public function test_a_school_that_never_chose_keeps_grades_7_to_9(): void
    {
        $school = School::factory()->create();

        $this->assertSame(Grade::JUNIOR, SchoolGrades::for($school));
    }

    public function test_a_teacher_mode_teacher_sets_the_school_grades_and_classes_follow_them(): void
    {
        $teacher = $this->signInAsTeacher();

        $this->postJson('/classes', ['grade' => 4, 'year' => now()->year])->assertJsonValidationErrors('grade');

        $this->putJson(route('grades.update'), ['grades' => [-1, 4, 5, 7]])->assertOk();
        $this->assertSame([-1, 4, 5, 7], $teacher->school->fresh()->grades);

        $this->postJson('/classes', ['grade' => 4, 'year' => now()->year])->assertOk();
        $this->assertSame(Grade::Four, SchoolClass::acrossSchools()->sole()->grade);
        $this->get(route('classes.create'))->assertOk()->assertSee('PP1')->assertDontSee('Grade 8');
    }

    public function test_a_grade_with_classes_this_year_stays_on_the_list(): void
    {
        $this->signInAsTeacher();
        $this->postJson('/classes', ['grade' => 7, 'year' => now()->year])->assertOk();

        $this->putJson(route('grades.update'), ['grades' => [8, 9]])->assertJsonValidationErrors('grades');
        $this->putJson(route('grades.update'), ['grades' => []])->assertJsonValidationErrors('grades');
        $this->putJson(route('grades.update'), ['grades' => [12]])->assertJsonValidationErrors('grades.0');
    }

    public function test_in_a_claimed_school_only_the_school_admin_changes_the_grades(): void
    {
        $school = School::factory()->claimed()->create();
        $this->signIn($this->userWithRole(Role::Teacher, ['school_id' => $school->id]));

        $this->get(route('grades.edit'))->assertOk()->assertSee(__('grades.view_only'));
        $this->putJson(route('grades.update'), ['grades' => [1, 2, 3]])->assertForbidden();
        $this->putJson(route('grades.mine.update'), ['grades' => [8]])->assertOk();

        $this->app['auth']->forgetGuards();
        $this->signInAsSchoolAdmin($school);
        $this->putJson(route('grades.update'), ['grades' => [1, 2, 3]])->assertOk();
        $this->assertSame([1, 2, 3], $school->fresh()->grades);
    }

    public function test_a_teacher_teaches_the_grades_of_their_classes_and_the_ones_they_chose(): void
    {
        $teacher = $this->signInAsTeacher();
        $this->assertSame(Grade::JUNIOR, TeacherGrades::for($teacher));

        $this->postJson('/classes', ['grade' => 8, 'year' => now()->year])->assertOk();
        $this->assertSame([Grade::Eight], TeacherGrades::for($teacher->fresh()));

        $this->putJson(route('grades.mine.update'), ['grades' => [9]])->assertOk();
        $this->assertSame([Grade::Eight, Grade::Nine], TeacherGrades::for($teacher->fresh()));
    }

    public function test_the_curriculum_template_reads_pp1_and_grade_words(): void
    {
        $teacher = $this->signInAsTeacher();
        $teacher->school->forceFill(['grades' => [-1, 7]])->save();

        $this->postJson('/curriculum', ['grade' => -1, 'name' => 'Test Pre-primary Area'])->assertOk();
        $this->get(route('curriculum.index', ['grade' => -1]))->assertOk()->assertSee('Test Pre-primary Area');
        $this->get(route('curriculum.index', ['grade' => 7]))->assertOk()->assertDontSee('Test Pre-primary Area');
    }

    public function test_the_four_level_scale_is_sourced_from_the_knec_framework(): void
    {
        foreach ([Grade::PP1, Grade::Three, Grade::Six, Grade::Eight] as $grade) {
            $scale = LevelScale::forGrade($grade);
            $this->assertSame('four', $scale->key);
            $this->assertSame(['EE', 'ME', 'AE', 'BE'], array_map(fn ($level) => $level->value, $scale->levels));
            $this->assertSame('5.2.3', $scale->source['section']);
        }

        $this->assertSame('Level 4', LevelScale::number(Level::Exceeding));
        $this->assertSame('Exceeding Expectation', Level::Exceeding->label());

        $this->signInAsTeacher();
        $this->get(route('assessments.settings'))->assertOk()->assertSee('section 5.2.3')->assertSee('Level 1');
    }
}
