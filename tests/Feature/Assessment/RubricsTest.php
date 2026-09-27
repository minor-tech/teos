<?php

// tests/Feature/Assessment/RubricsTest.php

namespace Tests\Feature\Assessment;

use App\Enums\Role;
use App\Models\AiCall;
use App\Models\Assessment;
use App\Models\Learner;
use App\Models\LearningArea;
use App\Models\Rubric;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\User;
use App\Support\Assessment\AssessmentResults;
use App\Support\Assessment\SbaTracker;
use App\Support\Rubrics\RubricOptions;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RubricsTest extends TestCase
{
    private const ANTHROPIC = 'https://api.anthropic.com/v1/messages';

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-09-30 10:00'));
        config(['teos.ai.provider' => 'anthropic', 'teos.ai.providers.anthropic.api_key' => 'test-key']);
    }

    /**
     * @return array{SchoolClass, list<Learner>, LearningArea}
     */
    private function classWithLearners(): array
    {
        $teacher = auth()->user();
        $this->postJson('/classes', ['grade' => 8, 'stream' => 'East', 'year' => 2026])->assertOk();
        $class = SchoolClass::acrossSchools()->latest('id')->firstOrFail();
        $learners = [];
        foreach (['Amani', 'Brian'] as $index => $name) {
            $this->postJson('/learners', ['class_id' => $class->id, 'admission_number' => '000'.($index + 1), 'first_name' => $name, 'last_name' => 'Otieno', 'gender' => 'female'])->assertOk();
            $learners[] = Learner::acrossSchools()->latest('id')->firstOrFail();
        }
        $area = (new LearningArea)->forceFill(['school_id' => $teacher->school_id, 'grade' => 8, 'name' => 'Test Science', 'created_by' => $teacher->id]);
        $area->save();
        $this->postJson('/assignments', ['class_id' => $class->id, 'learning_area_ids' => [$area->id]])->assertOk();

        return [$class, $learners, $area];
    }

    public function test_the_library_starts_with_the_starter_rubrics_labelled_as_teos_templates(): void
    {
        $this->signInAsTeacher();

        $this->get(route('rubrics.index'))
            ->assertOk()
            ->assertSee('Oral assessment rubric')
            ->assertSee('General CBC assessment rubric')
            ->assertSee('Project rubric')
            ->assertSee(__('rubrics.starter_label'))
            ->assertDontSee('Official');

        // Opening it again doesn't add them twice.
        $this->get(route('rubrics.index'))->assertOk();
        $this->assertSame(3, Rubric::query()->count());
        $oral = Rubric::query()->where('starter_key', 'oral')->sole();
        $this->assertSame(7, $oral->criteria()->count());
        $this->assertSame(['EE', 'ME', 'AE', 'BE'], array_keys($oral->criteria()->first()->descriptors));

        $this->get(route('rubrics.print', $oral))->assertOk()->assertSee('Clarity of speech')->assertSee(__('rubrics.starter_label'));
    }

    public function test_a_teacher_builds_a_rubric_and_every_level_needs_a_descriptor(): void
    {
        $this->signInAsTeacher();

        $criterion = ['name' => 'Accuracy', 'competency' => 'critical_thinking', 'EE' => 'All correct and explained', 'ME' => 'Mostly correct', 'AE' => 'Some correct', 'BE' => ''];
        $this->postJson(route('rubrics.store'), ['name' => 'Water filter', 'criteria' => [$criterion]])
            ->assertStatus(422)->assertJsonValidationErrors(['criteria.0.BE']);

        $criterion['BE'] = 'Not yet correct';
        $this->postJson(route('rubrics.store'), ['name' => 'Water filter', 'task' => 'Build a filter', 'criteria' => [$criterion, ['name' => '', 'EE' => '', 'ME' => '', 'AE' => '', 'BE' => '']]])->assertOk();

        $rubric = Rubric::query()->where('name', 'Water filter')->sole();
        $this->assertSame('custom', $rubric->source);
        $this->assertSame(1, $rubric->criteria()->count());
        $this->assertSame('critical_thinking', $rubric->criteria()->first()->competency);

        // A second rubric with the same name (any case) is refused.
        $this->postJson(route('rubrics.store'), ['name' => 'WATER FILTER', 'criteria' => [$criterion]])->assertStatus(422)->assertJsonValidationErrors(['name']);
    }

    public function test_an_assessment_is_scored_per_criterion_and_feeds_the_results_and_sba_tracker(): void
    {
        $this->signInAsTeacher();
        [$class, [$amani, $brian], $area] = $this->classWithLearners();
        $this->get(route('rubrics.index'));
        $rubric = Rubric::query()->where('starter_key', 'general')->sole();
        [$first, $second] = $rubric->criteria->all();

        $this->postJson(route('assessments.store'), ['subject' => $class->id.'-'.$area->id, 'name' => 'Project 1', 'type' => 'project', 'assessed_on' => '2026-09-28', 'scoring' => 'criteria'])
            ->assertStatus(422)->assertJsonValidationErrors(['rubric_id']);
        $this->postJson(route('assessments.store'), ['subject' => $class->id.'-'.$area->id, 'name' => 'Project 1', 'type' => 'project', 'assessed_on' => '2026-09-28', 'scoring' => 'criteria', 'rubric_id' => $rubric->id])->assertOk();
        $assessment = Assessment::query()->sole();

        $this->get(route('assessments.show', $assessment))->assertOk()->assertSee('C1')->assertSee($first->name)->assertSee($first->descriptors['EE']);

        $this->putJson(route('assessments.criteria.update', $assessment), ['criterion_id' => $first->id, 'levels' => [$amani->id => 'EE', $brian->id => 'AE']])
            ->assertOk()->assertJsonPath('redirect', route('assessments.show', [$assessment, 'sub' => $second->id]));
        $this->putJson(route('assessments.criteria.update', $assessment), ['criterion_id' => $second->id, 'levels' => [$amani->id => 'ME', $brian->id => 'XX']])
            ->assertStatus(422);
        $this->putJson(route('assessments.criteria.update', $assessment), ['criterion_id' => $second->id, 'levels' => [$amani->id => 'ME']])->assertOk();

        $results = AssessmentResults::for($assessment);
        // Amani: EE (4) and ME (3) = 3.5, Exceeding. Brian: AE only.
        $this->assertSame('EE', $results['rows'][$amani->id]['level']->value);
        $this->assertSame('AE', $results['rows'][$brian->id]['level']->value);
        $this->get(route('assessments.results', $assessment))->assertOk()->assertSee(__('assessments.results_help_criteria'));
        $this->get(route('rubrics.print', [$rubric, 'assessment' => $assessment->id]))->assertOk()->assertSee('Amani Otieno');

        $this->assertTrue(SbaTracker::scored([$assessment->id])[$assessment->id][$amani->id] ?? false);

        // A criterion of another rubric is refused; the rubric in use can't be deleted, or switched.
        $other = Rubric::query()->where('starter_key', 'oral')->sole();
        $this->putJson(route('assessments.criteria.update', $assessment), ['criterion_id' => $other->criteria->first()->id, 'levels' => [$amani->id => 'EE']])->assertStatus(422);
        $this->deleteJson(route('rubrics.destroy', $rubric))->assertStatus(422);
        $this->putJson(route('assessments.update', $assessment), ['name' => 'Project 1', 'type' => 'project', 'assessed_on' => '2026-09-28', 'rubric_id' => $other->id])->assertOk();
        $this->assertSame($rubric->id, $assessment->fresh()->rubric_id);
    }

    public function test_only_the_author_or_the_school_admin_changes_a_shared_rubric(): void
    {
        $school = School::factory()->claimed()->create();
        $admin = $this->userWithRole(Role::SchoolAdmin, ['school_id' => $school->id]);
        $author = $this->userWithRole(Role::Teacher, ['school_id' => $school->id]);
        $colleague = $this->userWithRole(Role::Teacher, ['school_id' => $school->id]);
        $criteria = [['name' => 'Accuracy', 'EE' => 'a', 'ME' => 'b', 'AE' => 'c', 'BE' => 'd']];

        $this->signIn($author);
        $this->postJson(route('rubrics.store'), ['name' => 'Mine', 'criteria' => $criteria])->assertOk();
        $rubric = Rubric::acrossSchools()->where('name', 'Mine')->sole();

        $this->switchTo($colleague);
        $this->get(route('rubrics.edit', $rubric))->assertOk()->assertSee(__('rubrics.view_only'));
        $this->putJson(route('rubrics.update', $rubric), ['name' => 'Taken over', 'criteria' => $criteria])->assertForbidden();
        $this->deleteJson(route('rubrics.destroy', $rubric))->assertForbidden();
        $this->get(route('rubrics.index'))->assertOk();
        $starter = Rubric::acrossSchools()->where('school_id', $school->id)->where('starter_key', 'oral')->sole();
        $this->putJson(route('rubrics.update', $starter), ['name' => 'Oral', 'criteria' => $criteria])->assertForbidden();

        $this->switchTo($admin);
        $this->putJson(route('rubrics.update', $rubric), ['name' => 'Renamed by admin', 'criteria' => $criteria])->assertOk();

        // Another school's rubric is not found.
        $this->switchTo($this->userWithRole(Role::Teacher, ['school_id' => School::factory()->claimed()->create()->id]));
        $this->get(route('rubrics.edit', $rubric))->assertNotFound();
    }

    public function test_ai_drafts_a_rubric_from_the_task_only_and_it_stays_a_draft_until_saved(): void
    {
        $this->signInAsTeacher();
        $this->classWithLearners();

        Http::fake([self::ANTHROPIC => Http::response([
            'type' => 'message', 'model' => 'claude-sonnet-5', 'stop_reason' => 'end_turn', 'usage' => ['input_tokens' => 300, 'output_tokens' => 400],
            'content' => [['type' => 'text', 'text' => json_encode(['criteria' => [
                ['name' => 'Design', 'EE' => 'Original design', 'ME' => 'Workable design', 'AE' => 'Design with help', 'BE' => 'No design yet'],
                ['name' => 'Testing', 'EE' => 'Tests and improves', 'ME' => 'Tests it', 'AE' => 'Tests with help', 'BE' => 'Does not test yet'],
            ]])]],
        ])]);

        $this->postJson(route('rubrics.draft'), ['task' => 'Grade 8 project: build a model water filter'])->assertOk();

        $rubric = Rubric::query()->where('source', 'ai')->sole();
        $this->assertSame('draft', $rubric->status);
        $this->assertSame(['Design', 'Testing'], $rubric->criteria->pluck('name')->all());
        $this->get(route('rubrics.edit', $rubric))->assertOk()->assertSee(__('rubrics.ai_label'));

        // Only the task went to AI: no learner names.
        Http::assertSent(fn (HttpRequest $request) => str_contains($request->body(), 'water filter') && ! str_contains($request->body(), 'Amani') && ! str_contains($request->body(), 'Otieno'));
        $this->assertSame('rubrics.draft', AiCall::query()->sole()->feature);

        // A draft can't score an assessment until a teacher saves it.
        $this->assertArrayNotHasKey($rubric->id, RubricOptions::ready(auth()->user()));
        $this->putJson(route('rubrics.update', $rubric), ['name' => $rubric->name, 'criteria' => $rubric->criteria->map(fn ($criterion) => ['name' => $criterion->name] + $criterion->descriptors)->all()])->assertOk();
        $this->assertSame('ready', $rubric->fresh()->status);
    }

    private function switchTo(User $user): void
    {
        $this->app['auth']->forgetGuards();
        $this->flushSession();
        app()->forgetScopedInstances();
        $this->signIn($user->fresh());
    }
}
