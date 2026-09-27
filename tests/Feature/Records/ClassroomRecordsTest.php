<?php

// tests/Feature/Records/ClassroomRecordsTest.php

namespace Tests\Feature\Records;

use App\Enums\Role;
use App\Models\BehaviourEntry;
use App\Models\CocurricularActivity;
use App\Models\Homework;
use App\Models\Learner;
use App\Models\LearnerClass;
use App\Models\LearningArea;
use App\Models\ParentContact;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Task;
use App\Models\TeachingAssignment;
use App\Models\TimetableSlot;
use App\Models\User;
use App\Support\Forms\FormCatalog;
use App\Support\Forms\FormRecordFacts;
use App\Support\Forms\FormSuggestions;
use App\Support\Forms\TlarWeek;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ClassroomRecordsTest extends TestCase
{
    private School $school;

    private User $admin;

    private User $classTeacher;

    private User $subjectTeacher;

    private User $otherTeacher;

    private SchoolClass $class;

    private LearningArea $area;

    /** @var list<Learner> */
    private array $learners = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-09-30 10:00'));

        // A claimed school: an admin, the class teacher, a subject teacher of the class, and a teacher of another class.
        $this->school = School::factory()->claimed()->create();
        $this->admin = $this->userWithRole(Role::SchoolAdmin, ['school_id' => $this->school->id]);
        $this->classTeacher = $this->userWithRole(Role::Teacher, ['school_id' => $this->school->id]);
        $this->subjectTeacher = $this->userWithRole(Role::Teacher, ['school_id' => $this->school->id]);
        $this->otherTeacher = $this->userWithRole(Role::Teacher, ['school_id' => $this->school->id]);

        $this->class = (new SchoolClass)->forceFill(['school_id' => $this->school->id, 'owner_id' => $this->admin->id, 'year' => 2026, 'grade' => 9, 'class_teacher_id' => $this->classTeacher->id]);
        $this->class->save();
        $other = (new SchoolClass)->forceFill(['school_id' => $this->school->id, 'owner_id' => $this->admin->id, 'year' => 2026, 'grade' => 8, 'class_teacher_id' => $this->otherTeacher->id]);
        $other->save();

        $this->area = (new LearningArea)->forceFill(['school_id' => $this->school->id, 'grade' => 9, 'name' => 'Test Science']);
        $this->area->save();
        (new TeachingAssignment)->forceFill(['school_id' => $this->school->id, 'owner_id' => $this->admin->id, 'teacher_id' => $this->subjectTeacher->id, 'school_class_id' => $this->class->id, 'learning_area_id' => $this->area->id])->save();

        foreach (['Amani', 'Brian', 'Chebet'] as $index => $name) {
            $learner = (new Learner)->forceFill(['school_id' => $this->school->id, 'owner_id' => $this->admin->id, 'admission_number' => '000'.($index + 1), 'first_name' => $name, 'last_name' => 'Otieno', 'gender' => 'female', 'status' => 'active', 'guardian_name' => 'SAMPLE Parent '.$name]);
            $learner->save();
            (new LearnerClass)->forceFill(['learner_id' => $learner->id, 'school_class_id' => $this->class->id, 'year' => 2026])->save();
            $this->learners[] = $learner;
        }
    }

    private function as(User $user): void
    {
        $this->app['auth']->forgetGuards();
        $this->flushSession();
        app()->forgetScopedInstances();
        $this->signIn($user->fresh());
    }

    public function test_homework_records_only_who_did_not_submit(): void
    {
        $this->as($this->subjectTeacher);
        [$amani, $brian] = $this->learners;

        $this->postJson(route('homework.store'), ['subject' => $this->class->id.'-'.$this->area->id, 'title' => 'Exercise 4.2', 'set_on' => '2026-09-28', 'due_on' => '2026-09-27'])
            ->assertJsonValidationErrors('due_on');
        $this->postJson(route('homework.store'), ['subject' => $this->class->id.'-'.$this->area->id, 'title' => 'Exercise 4.2', 'set_on' => '2026-09-28', 'due_on' => '2026-09-30'])->assertOk();
        $homework = Homework::query()->sole();

        $this->get(route('homework.show', $homework))->assertOk()->assertSee('Amani Otieno')->assertSee('Chebet Otieno');
        $this->putJson(route('homework.misses', $homework), ['missed' => ['', $brian->id, 999999]])->assertOk()
            ->assertJson(['message' => trans_choice('records.homework.saved', 1, ['count' => 1])]);

        $this->assertTrue($homework->fresh()->checked);
        $this->assertSame([$brian->id], $homework->misses()->pluck('learner_id')->all());
        $this->get(route('homework.index', ['class' => $this->class->id]))->assertOk()
            ->assertSee(trans_choice('records.homework.missing', 1, ['count' => 1]))
            ->assertSee(__('records.homework.class_rate', ['rate' => 67]));

        // It feeds the TLAR's "assignment given" for that day's lesson.
        (new TimetableSlot)->forceFill(['school_id' => $this->school->id, 'teacher_id' => $this->subjectTeacher->id, 'day' => 1, 'lesson' => 2, 'school_class_id' => $this->class->id, 'learning_area_id' => $this->area->id])->save();
        $week = TlarWeek::for($this->class, Carbon::parse('2026-09-28'));
        $this->assertTrue($week['grid'][1][2]['assignment']);

        // Someone who doesn't teach it can't open it.
        $this->as($this->otherTeacher);
        $this->get(route('homework.show', $homework))->assertForbidden();
    }

    public function test_behaviour_notes_are_seen_only_by_the_author_the_class_teacher_and_admins(): void
    {
        [$amani] = $this->learners;

        $this->as($this->subjectTeacher);
        $this->postJson(route('behaviour.store', $amani), ['kind' => 'positive', 'category' => 'leadership', 'note' => 'Led the group experiment.', 'value' => 'responsibility', 'happened_on' => '2026-09-29'])->assertOk();
        $this->postJson(route('behaviour.store', $amani), ['kind' => 'odd', 'category' => 'x', 'note' => '', 'happened_on' => '2027-01-01'])->assertJsonValidationErrors(['kind', 'category', 'note', 'happened_on']);
        $this->get(route('behaviour.learner', $amani))->assertOk()->assertSee('Led the group experiment.');

        $this->as($this->classTeacher);
        $this->get(route('behaviour.learner', $amani))->assertOk()->assertSee('Led the group experiment.');
        $this->postJson(route('behaviour.store', $amani), ['kind' => 'concern', 'category' => 'punctuality', 'note' => 'Late twice this week.', 'happened_on' => '2026-09-30'])->assertOk();

        $this->as($this->admin);
        $this->get(route('behaviour.learner', $amani))->assertOk()->assertSee('Late twice this week.')->assertSee('Led the group experiment.');

        // The subject teacher sees their own note, not the class teacher's.
        $this->as($this->subjectTeacher);
        $this->get(route('behaviour.learner', $amani))->assertSee('Led the group experiment.')->assertDontSee('Late twice this week.');

        // A teacher who doesn't teach the learner: no access at all.
        $this->as($this->otherTeacher);
        $this->get(route('behaviour.learner', $amani))->assertForbidden();
        $this->postJson(route('behaviour.store', $amani), ['kind' => 'positive', 'category' => 'effort', 'note' => 'x', 'happened_on' => '2026-09-30'])->assertForbidden();

        // Only the author (or an admin) deletes.
        $this->as($this->classTeacher);
        $this->deleteJson(route('behaviour.destroy', BehaviourEntry::acrossSchools()->where('kind', 'positive')->sole()))->assertForbidden();
    }

    public function test_a_parent_contact_with_a_follow_up_makes_a_planner_task(): void
    {
        [$amani] = $this->learners;
        $this->as($this->classTeacher);

        $this->get(route('parent-log.learner', $amani))->assertOk()->assertSee('SAMPLE Parent Amani');
        $this->postJson(route('parent-log.store', $amani), [
            'contacted_on' => '2026-09-30', 'channel' => 'call', 'reason' => 'Lateness', 'summary' => 'Discussed arriving on time.',
            'outcome' => 'Parent will drop her earlier.', 'follow_up_on' => '2026-10-07',
        ])->assertOk()->assertJson(['message' => __('records.parents.saved_with_task')]);

        $contact = ParentContact::query()->sole();
        $this->assertSame('SAMPLE Parent Amani', $contact->guardian_name);
        $task = Task::query()->findOrFail($contact->task_id);
        $this->assertSame([$this->classTeacher->id, '2026-10-07', __('records.parents.task_title', ['name' => 'Amani', 'reason' => 'Lateness'])], [$task->user_id, $task->due_on->toDateString(), $task->title]);

        $this->get(route('parent-log.index'))->assertSee(__('records.parents.follow_ups'))->assertSee('Lateness');

        // Restricted like behaviour: a subject teacher of the class doesn't see the class teacher's contacts.
        $this->as($this->subjectTeacher);
        $this->get(route('parent-log.learner', $amani))->assertOk()->assertDontSee('Discussed arriving on time.');
        $this->get(route('parent-log.index'))->assertDontSee('Lateness');
    }

    public function test_co_curricular_activities_feed_the_certificate_suggestions_and_ai_facts(): void
    {
        [$amani, $brian] = $this->learners;
        $this->as($this->classTeacher);

        $this->postJson(route('cocurricular.store'), ['name' => 'Debate Club', 'kind' => 'club'])->assertOk();
        $this->postJson(route('cocurricular.store'), ['name' => 'debate club', 'kind' => 'club'])->assertJsonValidationErrors('name');
        $activity = CocurricularActivity::query()->sole();

        $this->postJson(route('cocurricular.members', $activity), ['class_id' => $this->class->id, 'learner_ids' => [$amani->id], 'role' => 'captain'])->assertOk();
        $this->postJson(route('cocurricular.members', $activity), ['class_id' => $this->class->id, 'learner_ids' => [$amani->id, $brian->id], 'role' => 'member'])->assertOk()
            ->assertJson(['message' => trans_choice('records.cocurricular.members_added', 1, ['count' => 1])]);
        $this->postJson(route('cocurricular.achievements', $activity), ['learner_id' => $amani->id, 'title' => 'Amani won the county debate', 'level' => 'county', 'achieved_on' => '2026-09-20'])->assertOk();
        $this->postJson(route('behaviour.store', $amani), ['kind' => 'positive', 'category' => 'kindness', 'note' => 'Helped a classmate.', 'value' => 'love', 'happened_on' => '2026-09-29'])->assertOk();

        $suggested = FormSuggestions::for(FormCatalog::find(FormCatalog::KJSEA), $amani->fresh(), $this->class);
        $this->assertEqualsCanonicalizing(['communication', 'self_efficacy', 'citizenship'], $suggested['competencies']);
        $this->assertSame(['love'], $suggested['values']);

        $facts = FormRecordFacts::for($amani->fresh(), $this->class, 2026);
        $this->assertSame(['Debate Club (Captain)'], $facts['cocurricular_activities']);
        $this->assertSame(['County level (Debate Club)'], $facts['cocurricular_achievements']);
        $this->assertSame(['kindness' => 1], $facts['positive_notes_by_category']);
        // No free text (it may name people).
        $this->assertStringNotContainsString('Helped a classmate', json_encode($facts));
        $this->assertStringNotContainsString('won the county', json_encode($facts));

        // Another school's activity answers 404.
        $this->as($this->userWithRole(Role::Teacher));
        $this->get(route('cocurricular.show', $activity))->assertNotFound();
    }
}
