<?php

// tests/Feature/Learners/LearnerMoveTest.php

namespace Tests\Feature\Learners;

use App\Enums\LearnerStatus;
use App\Enums\Role;
use App\Models\Learner;
use App\Models\LearnerClass;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\User;
use Tests\TestCase;

class LearnerMoveTest extends TestCase
{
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

    private function addLearner(SchoolClass $class, string $admission, string $name = 'Amani Otieno'): Learner
    {
        [$first, $last] = explode(' ', $name);
        $this->postJson('/learners', [
            'class_id' => $class->id, 'admission_number' => $admission, 'first_name' => $first, 'last_name' => $last, 'gender' => 'female',
        ])->assertOk();

        return Learner::acrossSchools()->latest('id')->firstOrFail();
    }

    private function classOf(Learner $learner, int $year): ?int
    {
        return LearnerClass::query()->where('learner_id', $learner->id)->where('year', $year)->value('school_class_id');
    }

    public function test_ticked_learners_move_to_another_class_for_its_year(): void
    {
        $this->signInAsTeacher();
        $east = $this->addClass();
        $west = $this->addClass(['stream' => 'West']);
        $amani = $this->addLearner($east, '1', 'Amani Otieno');
        $brian = $this->addLearner($east, '2', 'Brian Kiprop');

        $this->get(route('learners.move', ['class' => $east->id]))->assertOk()->assertSee('Amani Otieno')->assertSee('Brian Kiprop');

        $this->postJson(route('learners.move.store'), ['learner_ids' => [$amani->id], 'class_id' => $west->id])
            ->assertOk()->assertJson(['redirect' => route('learners.index', ['class' => $west->id])]);

        $this->assertSame($west->id, $this->classOf($amani, 2026));
        $this->assertSame($east->id, $this->classOf($brian, 2026));

        $this->postJson(route('learners.move.store'), ['class_id' => $west->id])->assertStatus(422)->assertJsonValidationErrors('learner_ids');
    }

    public function test_moving_to_or_from_a_colleagues_class_is_refused(): void
    {
        $school = School::factory()->create();
        $this->signInAsTeacher($school);
        $theirs = $this->addClass();
        $theirLearner = $this->addLearner($theirs, '1');

        $this->switchTo($this->userWithRole(Role::Teacher, ['school_id' => $school->id]));
        $mine = $this->addClass(['stream' => 'West']);
        $myLearner = $this->addLearner($mine, '2');

        $this->postJson(route('learners.move.store'), ['learner_ids' => [$myLearner->id], 'class_id' => $theirs->id])->assertStatus(422)->assertJsonValidationErrors('class_id');
        $this->postJson(route('learners.move.store'), ['learner_ids' => [$theirLearner->id], 'class_id' => $mine->id])->assertStatus(422)->assertJsonValidationErrors('learner_ids');
        $this->assertSame($theirs->id, $this->classOf($theirLearner, 2026));
    }

    public function test_a_class_is_promoted_into_a_new_class_with_the_same_stream_leaving_repeaters(): void
    {
        $this->signInAsTeacher();
        $east = $this->addClass();
        $amani = $this->addLearner($east, '1', 'Amani Otieno');
        $brian = $this->addLearner($east, '2', 'Brian Kiprop');

        $this->get(route('learners.promote', ['class' => $east->id]))->assertOk()->assertSee(__('learners.promote.new_class', ['name' => 'Grade 8 East, 2027']));

        $this->postJson(route('learners.promote.store', $east), ['learner_ids' => [$amani->id], 'target' => 'new'])->assertOk();

        $grade8 = SchoolClass::acrossSchools()->where('year', 2027)->sole();
        $this->assertSame([8, 'East'], [$grade8->grade->value, $grade8->load('stream')->stream->name]);
        $this->assertSame($grade8->id, $this->classOf($amani, 2027));
        $this->assertSame($east->id, $this->classOf($amani, 2026), 'Last year stays in the history.');
        $this->assertNull($this->classOf($brian, 2027), 'Unticked learners stay behind.');

        // Next time the existing class is offered instead of a new one.
        $this->get(route('learners.promote', ['class' => $east->id]))->assertOk()->assertSee('Grade 8 East, 2027')->assertDontSee(__('learners.promote.new_class', ['name' => 'Grade 8 East, 2027']));
        $this->postJson(route('learners.promote.store', $east), ['learner_ids' => [$brian->id], 'target' => (string) $grade8->id])->assertOk();
        $this->assertSame($grade8->id, $this->classOf($brian, 2027));
        $this->assertSame(1, SchoolClass::acrossSchools()->where('year', 2027)->count());

        $this->postJson(route('learners.promote.store', $east), ['learner_ids' => [$brian->id], 'target' => ''])->assertStatus(422)->assertJsonValidationErrors('target');
    }

    public function test_grade_nine_learners_are_marked_as_left(): void
    {
        $this->signInAsTeacher();
        $nine = $this->addClass(['grade' => 9]);
        $amani = $this->addLearner($nine, '1');

        $this->get(route('learners.promote', ['class' => $nine->id]))->assertOk()->assertSee(__('learners.promote.grade9_intro', ['grade' => 'Grade 9']));
        $this->postJson(route('learners.promote.store', $nine), ['learner_ids' => [$amani->id]])->assertOk();

        $this->assertSame(LearnerStatus::Left, $amani->fresh()->status);
        $this->get(route('learners.promote', ['class' => $nine->id]))->assertSee(__('learners.move.empty'));
    }

    public function test_another_schools_class_cannot_be_promoted(): void
    {
        $this->signInAsTeacher();
        $class = $this->addClass();
        $learner = $this->addLearner($class, '1');

        $this->switchTo($this->userWithRole(Role::Teacher));
        $this->postJson(route('learners.promote.store', $class), ['learner_ids' => [$learner->id], 'target' => 'new'])->assertNotFound();
    }
}
