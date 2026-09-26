<?php

// tests/Feature/Assessment/ProgressTest.php

namespace Tests\Feature\Assessment;

use App\Enums\Role;
use App\Models\Assessment;
use App\Models\Learner;
use App\Models\LearningArea;
use App\Models\SchoolClass;
use App\Models\Strand;
use App\Models\SubStrand;
use App\Models\User;
use App\Policies\AssessmentPolicy;
use App\Support\Assessment\LearnerProgress;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ProgressTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-09-28 09:00'));
    }

    private function switchTo(User $user): User
    {
        $this->app['auth']->forgetGuards();
        $this->flushSession();

        return $this->signIn($user->fresh());
    }

    /**
     * A Grade 7 class with three learners and a made-up learning area with two strands of one sub-strand each.
     *
     * @return array{SchoolClass, LearningArea, list<Learner>, list<SubStrand>}
     */
    private function setUpClass(): array
    {
        $teacher = auth()->user();
        $this->postJson('/classes', ['grade' => 7, 'stream' => 'East', 'year' => 2026])->assertOk();
        $class = SchoolClass::acrossSchools()->latest('id')->firstOrFail();

        $area = (new LearningArea)->forceFill(['school_id' => $teacher->school_id, 'grade' => 7, 'name' => 'Test Area', 'created_by' => $teacher->id]);
        $area->save();
        $subs = [];
        foreach (['1.0' => 'Numbers', '2.0' => 'Measurement'] as $number => $name) {
            $strand = (new Strand)->forceFill(['learning_area_id' => $area->id, 'number' => $number, 'name' => $name, 'sort_order' => (int) $number, 'created_by' => $teacher->id]);
            $strand->save();
            $sub = (new SubStrand)->forceFill(['strand_id' => $strand->id, 'number' => ((int) $number).'.1', 'name' => $name.' sub', 'created_by' => $teacher->id]);
            $sub->save();
            $subs[] = $sub;
        }

        $learners = [];
        foreach ([['0001', 'Amani', 'Otieno'], ['0002', 'Brian', 'Kiprop'], ['0003', 'Chebet', 'Wanjiru']] as [$adm, $first, $last]) {
            $this->postJson('/learners', ['class_id' => $class->id, 'admission_number' => $adm, 'first_name' => $first, 'last_name' => $last, 'gender' => 'female'])->assertOk();
            $learners[] = Learner::acrossSchools()->latest('id')->firstOrFail();
        }

        $this->postJson('/assignments', ['class_id' => $class->id, 'learning_area_ids' => [$area->id]])->assertOk();

        return [$class, $area, $learners, $subs];
    }

    private function assessment(SchoolClass $class, LearningArea $area, array $input): Assessment
    {
        $this->postJson(route('assessments.store'), [
            'subject' => $class->id.'-'.$area->id, 'name' => 'CAT', 'type' => 'cat', 'assessed_on' => '2026-09-28', 'scoring' => 'marks', 'out_of' => 50, ...$input,
        ])->assertOk();

        return Assessment::acrossSchools()->latest('id')->firstOrFail();
    }

    /**
     * Two rubric assessments over both strands, and three CATs where Brian's marks fall.
     *
     * @param  list<Learner>  $learners
     * @param  list<SubStrand>  $subs
     */
    private function enterResults(SchoolClass $class, LearningArea $area, array $learners, array $subs): void
    {
        [$amani, $brian, $chebet] = $learners;
        $ids = array_map(fn (SubStrand $sub) => $sub->id, $subs);

        foreach ([['Project 1', ['ME', 'AE', 'BE'], ['EE', 'ME', 'ME']], ['Project 2', ['EE', 'AE', 'AE'], ['EE', 'BE', 'ME']]] as [$name, $numbers, $measurement]) {
            $rubric = $this->assessment($class, $area, ['name' => $name, 'type' => 'project', 'scoring' => 'rubric', 'out_of' => null, 'sub_strand_ids' => $ids]);
            $this->putJson(route('assessments.levels.update', $rubric), ['sub_strand_id' => $ids[0], 'levels' => [$amani->id => $numbers[0], $brian->id => $numbers[1], $chebet->id => $numbers[2]]])->assertOk();
            $this->putJson(route('assessments.levels.update', $rubric), ['sub_strand_id' => $ids[1], 'levels' => [$amani->id => $measurement[0], $brian->id => $measurement[1], $chebet->id => $measurement[2]]])->assertOk();
        }

        foreach ([['CAT 1', '2026-09-01', [40, 40, 20]], ['CAT 2', '2026-09-14', [42, 38, 22]], ['CAT 3', '2026-09-25', [41, 30, 21]]] as [$name, $date, [$a, $b, $c]]) {
            $cat = $this->assessment($class, $area, ['name' => $name, 'assessed_on' => $date]);
            $this->putJson(route('assessments.marks.update', $cat), ['marks' => [$amani->id => $a, $brian->id => $b, $chebet->id => $c]])->assertOk();
        }
    }

    public function test_the_class_view_answers_who_needs_help_in_each_strand_in_one_tap(): void
    {
        $this->signInAsTeacher();
        [$class, $area, $learners, $subs] = $this->setUpClass();
        [$amani, $brian, $chebet] = $learners;
        $this->enterResults($class, $area, $learners, $subs);

        $this->get(route('assessments.index'))->assertSee(route('progress.index'));

        // Numbers: Amani ME+EE = EE; Brian AE+AE = AE; Chebet BE+AE = 1.5 = AE. Measurement: Brian ME+BE = 2 = AE.
        $response = $this->get(route('progress.index', ['subject' => $class->id.'-'.$area->id]))->assertOk()
            ->assertSeeInOrder(['1.0 Numbers', trans_choice('progress.below_count', 2, ['count' => 2]), 'Brian Kiprop', 'Chebet Wanjiru', '2.0 Measurement', trans_choice('progress.below_count', 1, ['count' => 1]), 'Brian Kiprop'])
            ->assertSee(__('progress.falling_title'))
            ->assertSee(__('progress.falling_row', ['latest' => 60, 'earlier' => 78]));
        $this->assertStringNotContainsString('Amani Otieno</span>'."\n".'                                <span class="teos-level-text', $response->getContent());

        // Below AE: only BE learners, so nobody in either strand (averages are AE or better).
        $this->get(route('progress.index', ['subject' => $class->id.'-'.$area->id, 'below' => 'AE']))->assertOk()
            ->assertSee(trans_choice('progress.below_count', 0, ['count' => 0]));
    }

    public function test_the_learner_page_shows_strand_levels_marks_over_time_and_attendance_and_prints(): void
    {
        $this->signInAsTeacher();
        [$class, $area, $learners, $subs] = $this->setUpClass();
        [, $brian, $chebet] = $learners;
        $this->enterResults($class, $area, $learners, $subs);

        $this->putJson(route('attendance.update', $class), ['date' => '2026-09-28', 'marks' => [$brian->id => 'absent']])->assertOk();

        $this->get(route('progress.learner', $brian))->assertOk()
            ->assertSee(__('progress.rate', ['rate' => 0]))
            ->assertSeeInOrder(['Test Area', __('progress.falling_badge'), '1.0 Numbers', 'AE', '2.0 Measurement', 'AE', 'CAT 1', '40/50', '80', 'EE', 'CAT 2', '38/50', 'CAT 3', '30/50', '60', 'ME'])
            ->assertSee(route('progress.print', $brian));

        $this->get(route('progress.learner', $chebet))->assertOk()->assertSee(__('progress.rate', ['rate' => 100]))->assertDontSee(__('progress.falling_badge'));

        $this->get(route('progress.print', $brian))->assertOk()
            ->assertSee(__('progress.print_title', ['name' => 'Brian Kiprop']))
            ->assertSee('30/50');
    }

    public function test_falling_needs_a_clear_drop_from_the_earlier_average(): void
    {
        $this->assertFalse(LearnerProgress::isFalling([80.0]));
        $this->assertFalse(LearnerProgress::isFalling([80.0, null, 71.0]));
        $this->assertTrue(LearnerProgress::isFalling([80.0, null, 70.0]));
        $this->assertTrue(LearnerProgress::isFalling([90.0, 70.0, 69.0]));
    }

    public function test_only_who_teaches_the_learners_class_sees_their_progress(): void
    {
        $teacher = $this->signInAsTeacher();
        [, , [$amani]] = $this->setUpClass();

        $this->switchTo($this->userWithRole(Role::Teacher, ['school_id' => $teacher->school_id]));
        $this->get(route('progress.learner', $amani))->assertNotFound();
        $this->get(route('progress.index'))->assertOk()->assertSee(__('assessments.no_subjects_help'));

        $this->switchTo($this->signInAsTeacher());
        $this->get(route('progress.print', $amani))->assertNotFound();

        // Unit check of the policy for a colleague who can find the learner but doesn't teach the class.
        $colleague = $this->userWithRole(Role::Teacher, ['school_id' => $teacher->school_id]);
        $this->assertTrue((new AssessmentPolicy)->viewProgress($colleague, $amani)->denied());
        $this->assertTrue((new AssessmentPolicy)->viewProgress($teacher->fresh(), $amani)->allowed());
    }
}
