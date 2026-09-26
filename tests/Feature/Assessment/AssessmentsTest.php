<?php

// tests/Feature/Assessment/AssessmentsTest.php

namespace Tests\Feature\Assessment;

use App\Enums\Level;
use App\Enums\Role;
use App\Enums\Scoring;
use App\Models\AcademicYear;
use App\Models\Assessment;
use App\Models\AssessmentLevel;
use App\Models\AssessmentMark;
use App\Models\Learner;
use App\Models\LearningArea;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Strand;
use App\Models\SubStrand;
use App\Models\Term;
use App\Models\User;
use App\Support\Assessment\LevelMapping;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AssessmentsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-09-28 10:00'));
    }

    private function switchTo(User $user): User
    {
        $this->app['auth']->forgetGuards();
        $this->flushSession();

        return $this->signIn($user->fresh());
    }

    /**
     * A class with three learners, a made-up learning area with two sub-strands, taught by the signed-in user.
     *
     * @return array{SchoolClass, LearningArea, list<Learner>, list<SubStrand>}
     */
    private function setUpClass(?User $teacher = null, array $classInput = []): array
    {
        $teacher ??= auth()->user();
        $this->postJson('/classes', ['grade' => 7, 'stream' => 'East', 'year' => 2026, ...$classInput])->assertOk();
        $class = SchoolClass::acrossSchools()->latest('id')->firstOrFail();

        $area = (new LearningArea)->forceFill(['school_id' => $teacher->school_id, 'grade' => 7, 'name' => 'Test Area', 'created_by' => $teacher->id]);
        $area->save();
        $strand = (new Strand)->forceFill(['learning_area_id' => $area->id, 'number' => '1.0', 'name' => 'Test strand', 'created_by' => $teacher->id]);
        $strand->save();
        $subs = [];
        foreach (['1.1', '1.2'] as $number) {
            $sub = (new SubStrand)->forceFill(['strand_id' => $strand->id, 'number' => $number, 'name' => 'Test sub '.$number, 'created_by' => $teacher->id]);
            $sub->save();
            $subs[] = $sub;
        }

        $learners = [];
        foreach ([['0001', 'Amani', 'Otieno'], ['0002', 'Brian', 'Kiprop'], ['0003', 'Chebet', 'Wanjiru']] as [$adm, $first, $last]) {
            $this->postJson('/learners', ['class_id' => $class->id, 'admission_number' => $adm, 'first_name' => $first, 'last_name' => $last, 'gender' => 'female'])->assertOk();
            $learners[] = Learner::acrossSchools()->latest('id')->firstOrFail();
        }

        return [$class, $area, $learners, $subs];
    }

    private function create(SchoolClass $class, LearningArea $area, array $input = []): TestResponse
    {
        return $this->postJson(route('assessments.store'), [
            'subject' => $class->id.'-'.$area->id, 'name' => 'CAT 1', 'type' => 'cat', 'assessed_on' => '2026-09-28', 'scoring' => 'marks', 'out_of' => 50, ...$input,
        ]);
    }

    private function teach(SchoolClass $class, LearningArea $area, ?int $teacherId = null): void
    {
        $this->postJson('/assignments', array_filter(['class_id' => $class->id, 'teacher_id' => $teacherId, 'learning_area_ids' => [$area->id]]))->assertOk();
    }

    // --- Marks ----------------------------------------------------------------------------------

    public function test_a_marks_assessment_is_created_in_seconds_and_the_results_are_worked_out(): void
    {
        $this->signInAsTeacher();
        [$class, $area, [$amani, $brian, $chebet]] = $this->setUpClass();
        $this->teach($class, $area);
        $year = (new AcademicYear)->forceFill(['year' => 2026]);
        $year->save();
        $term = (new Term)->forceFill(['academic_year_id' => $year->id, 'number' => 3, 'starts_on' => '2026-08-24', 'ends_on' => '2026-10-30']);
        $term->save();

        $this->get(route('assessments.create', ['subject' => $class->id.'-'.$area->id]))->assertOk()->assertSee('Grade 7 East · Test Area');
        $this->create($class, $area)->assertOk();

        $assessment = Assessment::acrossSchools()->sole();
        $this->assertSame([Scoring::Marks, 50, $term->id], [$assessment->scoring, $assessment->out_of, $assessment->term_id]);

        $this->get(route('assessments.show', $assessment))->assertOk()->assertSee('Amani Otieno')->assertSee('data-teos-marks-grid', false);

        $this->putJson(route('assessments.marks.update', $assessment), ['marks' => [$amani->id => '45', $brian->id => '51', $chebet->id => '']])
            ->assertStatus(422)->assertJsonValidationErrors(['marks.'.$brian->id => __('assessments.above_out_of', ['out_of' => 50])]);
        $this->putJson(route('assessments.marks.update', $assessment), ['marks' => [$amani->id => '45', $brian->id => '20,5', $chebet->id => ''], 'absent' => [$chebet->id]])
            ->assertOk()->assertJson(['redirect' => route('assessments.results', $assessment)]);

        $this->assertSame([45.0, 20.5], AssessmentMark::query()->whereNotNull('mark')->orderBy('learner_id')->pluck('mark')->map(fn ($mark) => (float) $mark)->all());
        $this->assertTrue(AssessmentMark::query()->where('learner_id', $chebet->id)->sole()->absent);

        // 45/50 = 90% EE, 20.5/50 = 41% AE on the SAMPLE mapping; no positions by default.
        $this->get(route('assessments.results', $assessment))->assertOk()
            ->assertSee('3/3')
            ->assertSee('65.5%')
            ->assertSee(__('assessments.range', ['high' => 45, 'low' => 20.5]))
            ->assertSee(__('assessments.sample_mapping'))
            ->assertSeeInOrder(['Brian Kiprop', '20.5', '41', 'AE', 'Amani Otieno', '45', '90', 'EE'])
            ->assertDontSee('<th scope="col">#</th>', false);
    }

    public function test_the_school_can_set_its_own_mapping_and_show_positions(): void
    {
        $this->signInAsTeacher();
        [$class, $area, [$amani, $brian]] = $this->setUpClass();
        $this->teach($class, $area);
        $this->create($class, $area)->assertOk();
        $assessment = Assessment::acrossSchools()->sole();
        $this->putJson(route('assessments.marks.update', $assessment), ['marks' => [$amani->id => '30', $brian->id => '45']])->assertOk();

        $this->putJson(route('assessments.settings.update'), ['levels' => ['EE' => 80, 'ME' => 85, 'AE' => 40]])
            ->assertStatus(422)->assertJsonValidationErrors('levels.ME');
        $this->putJson(route('assessments.settings.update'), ['levels' => ['EE' => 85, 'ME' => 60, 'AE' => 40], 'show_positions' => '1'])->assertOk();

        $mapping = LevelMapping::for(auth()->user()->school->fresh());
        $this->assertFalse($mapping->isSample);
        $this->assertSame(Level::Meeting, $mapping->levelFor(60.0));
        $this->assertSame(Level::Below, $mapping->levelFor(39.9));

        // 45/50 = 90% EE, position 1; 30/50 = 60% ME, position 2.
        $this->get(route('assessments.results', $assessment))->assertOk()
            ->assertSee('<th scope="col">#</th>', false)
            ->assertSeeInOrder(['1', 'Brian Kiprop', '90', 'EE', '2', 'Amani Otieno', '60', 'ME'])
            ->assertDontSee(__('assessments.sample_mapping'));
    }

    // --- Rubric ---------------------------------------------------------------------------------

    public function test_rubric_levels_are_tapped_one_sub_strand_at_a_time(): void
    {
        $this->signInAsTeacher();
        [$class, $area, [$amani, $brian], [$sub1, $sub2]] = $this->setUpClass();
        $this->teach($class, $area);

        $this->create($class, $area, ['scoring' => 'rubric', 'sub_strand_ids' => []])->assertStatus(422)->assertJsonValidationErrors('sub_strand_ids');
        $this->create($class, $area, ['scoring' => 'rubric', 'out_of' => null, 'sub_strand_ids' => [$sub1->id, $sub2->id]])->assertOk();
        $assessment = Assessment::acrossSchools()->sole();

        $this->get(route('assessments.show', $assessment))->assertOk()->assertSee('Test sub 1.1')->assertSee('id="level-'.$amani->id.'-EE"', false);

        $this->putJson(route('assessments.levels.update', $assessment), ['sub_strand_id' => $sub1->id, 'levels' => [$amani->id => 'EE', $brian->id => 'XX']])
            ->assertStatus(422)->assertJsonValidationErrors('levels.'.$brian->id);
        $this->putJson(route('assessments.levels.update', $assessment), ['sub_strand_id' => $sub1->id, 'levels' => [$amani->id => 'EE', $brian->id => 'AE']])
            ->assertOk()->assertJson(['redirect' => route('assessments.show', [$assessment, 'sub' => $sub2->id])]);
        $this->putJson(route('assessments.levels.update', $assessment), ['sub_strand_id' => $sub2->id, 'levels' => [$amani->id => 'ME', $brian->id => 'BE']])
            ->assertOk()->assertJson(['redirect' => route('assessments.results', $assessment)]);

        $this->assertSame(4, AssessmentLevel::query()->count());
        // Amani: EE (4) + ME (3) = 3.5 → EE; Brian: AE (2) + BE (1) = 1.5 → AE.
        $this->get(route('assessments.results', $assessment))->assertOk()
            ->assertSeeInOrder(['Brian Kiprop', 'AE', 'BE', 'AE', 'Amani Otieno', 'EE', 'ME', 'EE']);

        // A sub-strand an assessment covers can't be deleted from the curriculum.
        $this->deleteJson(route('curriculum.items.destroy', $area), ['item' => 'sub-'.$sub1->id])
            ->assertStatus(422)->assertJsonValidationErrors(['item' => __('curriculum.assessed')]);

        // Clearing a level removes it.
        $this->putJson(route('assessments.levels.update', $assessment), ['sub_strand_id' => $sub2->id, 'levels' => [$amani->id => '']])->assertOk();
        $this->assertSame(3, AssessmentLevel::query()->count());
    }

    // --- Changing and who may ------------------------------------------------------------------

    public function test_changes_keep_the_results_safe(): void
    {
        $this->signInAsTeacher();
        [$class, $area, [$amani]] = $this->setUpClass();
        $this->teach($class, $area);
        $this->create($class, $area)->assertOk();
        $assessment = Assessment::acrossSchools()->sole();
        $this->putJson(route('assessments.marks.update', $assessment), ['marks' => [$amani->id => '40']])->assertOk();

        $this->putJson(route('assessments.update', $assessment), ['name' => 'CAT 1 (redone)', 'type' => 'exam', 'assessed_on' => '2026-09-25', 'out_of' => 30])
            ->assertStatus(422)->assertJsonValidationErrors(['out_of' => __('assessments.out_of_below_marks', ['mark' => 40])]);
        $this->putJson(route('assessments.update', $assessment), ['name' => 'CAT 1 (redone)', 'type' => 'exam', 'assessed_on' => '2026-09-25', 'out_of' => 40, 'scoring' => 'rubric'])->assertOk();
        $this->assertSame(['CAT 1 (redone)', 40, Scoring::Marks], [$assessment->fresh()->name, $assessment->fresh()->out_of, $assessment->fresh()->scoring]);

        // A learner with results, or an assessed learning area, can't be deleted.
        $this->deleteJson(route('learners.destroy', $amani))->assertStatus(422)->assertJsonValidationErrors(['learner' => __('learners.has_results')]);
        $this->deleteJson(route('curriculum.items.destroy', $area), ['item' => 'area'])->assertStatus(422)->assertJsonValidationErrors('item');

        $this->deleteJson(route('assessments.destroy', $assessment))->assertOk();
        $this->assertSame(0, AssessmentMark::query()->count());
    }

    public function test_only_the_teacher_of_the_class_and_learning_area_and_the_school_admin_record_results(): void
    {
        $school = School::factory()->claimed()->create();
        $this->signInAsSchoolAdmin($school);
        $teacher = $this->userWithRole(Role::Teacher, ['school_id' => $school->id]);
        $colleague = $this->userWithRole(Role::Teacher, ['school_id' => $school->id]);
        [$class, $area] = $this->setUpClass();
        $this->teach($class, $area, $teacher->id);

        $this->create($class, $area)->assertOk(); // the school admin
        $assessment = Assessment::acrossSchools()->sole();

        $this->switchTo($teacher);
        $this->get(route('assessments.index'))->assertOk()->assertSee('CAT 1');
        $this->get(route('assessments.show', $assessment))->assertOk();
        $this->get(route('assessments.settings'))->assertOk()->assertSee(__('assessments.settings.view_only'));
        $this->putJson(route('assessments.settings.update'), ['levels' => ['EE' => 80, 'ME' => 60, 'AE' => 40]])->assertForbidden();

        $this->switchTo($colleague);
        $this->get(route('assessments.index'))->assertOk()->assertDontSee('CAT 1');
        $this->get(route('assessments.show', $assessment))->assertForbidden();
        $this->create($class, $area)->assertForbidden();

        $this->switchTo($this->userWithRole(Role::Teacher));
        $this->get(route('assessments.show', $assessment))->assertNotFound();
        $this->create($class, $area)->assertStatus(422)->assertJsonValidationErrors('subject');
    }
}
