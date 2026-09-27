<?php

// tests/Feature/Exams/PerformanceTrackerTest.php

namespace Tests\Feature\Exams;

use App\Enums\Role;
use App\Models\AiCall;
use App\Models\Assessment;
use App\Models\AssessmentMark;
use App\Models\ExamAnalysis;
use App\Models\ExamQuestion;
use App\Models\Learner;
use App\Models\LearnerClass;
use App\Models\LearningArea;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Strand;
use App\Models\SubStrand;
use App\Models\TeachingAssignment;
use App\Models\User;
use App\Support\Exams\ExamMetrics;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PerformanceTrackerTest extends TestCase
{
    private const ANTHROPIC = 'https://api.anthropic.com/v1/messages';

    private School $school;

    private User $teacher;

    private User $otherTeacher;

    private SchoolClass $class;

    private LearningArea $area;

    private SubStrand $fractions;

    private SubStrand $shapes;

    /** @var list<Learner> */
    private array $learners = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-09-30 10:00'));
        Storage::fake('local');
        config(['teos.ai.provider' => 'anthropic', 'teos.ai.providers.anthropic.api_key' => 'test-key']);

        $this->school = School::factory()->claimed()->create();
        $admin = $this->userWithRole(Role::SchoolAdmin, ['school_id' => $this->school->id]);
        $this->teacher = $this->userWithRole(Role::Teacher, ['school_id' => $this->school->id]);
        $this->otherTeacher = $this->userWithRole(Role::Teacher, ['school_id' => $this->school->id]);

        $this->class = (new SchoolClass)->forceFill(['school_id' => $this->school->id, 'owner_id' => $admin->id, 'year' => 2026, 'grade' => 8]);
        $this->class->save();
        $this->area = (new LearningArea)->forceFill(['school_id' => $this->school->id, 'grade' => 8, 'name' => 'Test Mathematics']);
        $this->area->save();
        (new TeachingAssignment)->forceFill(['school_id' => $this->school->id, 'owner_id' => $admin->id, 'teacher_id' => $this->teacher->id, 'school_class_id' => $this->class->id, 'learning_area_id' => $this->area->id])->save();

        $numbers = (new Strand)->forceFill(['learning_area_id' => $this->area->id, 'number' => '1.0', 'name' => 'Numbers', 'sort_order' => 1]);
        $numbers->save();
        $geometry = (new Strand)->forceFill(['learning_area_id' => $this->area->id, 'number' => '2.0', 'name' => 'Geometry', 'sort_order' => 2]);
        $geometry->save();
        $this->fractions = (new SubStrand)->forceFill(['strand_id' => $numbers->id, 'number' => '1.3', 'name' => 'Fractions']);
        $this->fractions->save();
        $this->shapes = (new SubStrand)->forceFill(['strand_id' => $geometry->id, 'number' => '2.1', 'name' => 'Shapes']);
        $this->shapes->save();

        foreach (['Amani', 'Brian', 'Chebet', 'Daudi'] as $index => $name) {
            $learner = (new Learner)->forceFill(['school_id' => $this->school->id, 'owner_id' => $admin->id, 'admission_number' => 'ADM-00'.($index + 1), 'first_name' => $name, 'last_name' => 'Mutua', 'gender' => 'female', 'status' => 'active']);
            $learner->save();
            (new LearnerClass)->forceFill(['learner_id' => $learner->id, 'school_class_id' => $this->class->id, 'year' => 2026])->save();
            $this->learners[] = $learner;
        }

        $this->as($this->teacher);
    }

    private function as(User $user): void
    {
        $this->app['auth']->forgetGuards();
        $this->flushSession();
        app()->forgetScopedInstances();
        $this->signIn($user->fresh());
    }

    /**
     * @param  array<string, mixed>  $answer
     * @return array<string, mixed>
     */
    private function claude(array $answer): array
    {
        return [
            'type' => 'message', 'model' => 'claude-sonnet-5', 'stop_reason' => 'end_turn', 'usage' => ['input_tokens' => 800, 'output_tokens' => 400],
            'content' => [['type' => 'text', 'text' => json_encode($answer)]],
        ];
    }

    /**
     * An exam with two questions (Q1 fractions /10, Q2 shapes /10) and marks for all four learners.
     */
    private function readyExam(): ExamAnalysis
    {
        $this->post(route('exams.store'), ['subject' => $this->class->id.'-'.$this->area->id, 'name' => 'Term 2 exam', 'assessed_on' => '2026-09-28'], ['Accept' => 'application/json'])->assertOk();
        $analysis = ExamAnalysis::acrossSchools()->sole();
        $this->putJson(route('exams.questions.update', $analysis), ['questions' => [
            ['number' => '1', 'marks' => '10', 'text' => 'Add fractions', 'sub_strand_id' => $this->fractions->id],
            ['number' => '2', 'marks' => '10', 'text' => 'Name shapes', 'sub_strand_id' => $this->shapes->id],
        ]])->assertOk();
        [$q1, $q2] = ExamQuestion::query()->orderBy('sort_order')->get()->all();
        [$amani, $brian, $chebet, $daudi] = $this->learners;

        // Totals: Amani 18 (90%), Brian 12 (60%), Chebet 8 (40%), Daudi 4 (20%).
        $this->putJson(route('exams.marks.update', $analysis), ['marks' => [
            $amani->id => [$q1->id => '9', $q2->id => '9'],
            $brian->id => [$q1->id => '4', $q2->id => '8'],
            $chebet->id => [$q1->id => '2', $q2->id => '6'],
            $daudi->id => [$q1->id => '1', $q2->id => '3'],
        ]])->assertOk();

        return $analysis->fresh();
    }

    public function test_ai_reads_the_paper_into_questions_the_teacher_confirms(): void
    {
        Http::fake([self::ANTHROPIC => Http::response($this->claude(['questions' => [
            ['number' => '1', 'marks' => 4, 'text' => 'Add 1/4 and 2/4', 'sub_strand_id' => $this->fractions->id],
            ['number' => '2a', 'marks' => 6, 'text' => 'Draw a hexagon', 'sub_strand_id' => 999999],
        ]]))]);

        $this->post(route('exams.store'), [
            'subject' => $this->class->id.'-'.$this->area->id, 'name' => 'CAT 3', 'assessed_on' => '2026-09-28',
            'paper' => [UploadedFile::fake()->image('paper-1.jpg', 900, 1200)],
        ], ['Accept' => 'application/json'])->assertOk();

        $analysis = ExamAnalysis::acrossSchools()->sole();
        $this->assertSame('review', $analysis->status);
        $this->assertSame([$this->fractions->id, null], array_column($analysis->extracted['questions'], 'sub_strand_id'));
        $this->assertSame('exams.read_paper', AiCall::query()->sole()->feature);
        Http::assertSent(fn (HttpRequest $request) => str_contains($request->body(), '1.3 Fractions') && ! str_contains($request->body(), 'Amani'));

        $this->get(route('exams.show', $analysis))->assertOk()->assertSee(__('exams.ai_read'))->assertSee('Draw a hexagon');

        $paper = $analysis->paper_paths[0];
        $this->putJson(route('exams.questions.update', $analysis), ['questions' => [
            ['number' => '1', 'marks' => '4', 'text' => 'Add 1/4 and 2/4', 'sub_strand_id' => $this->fractions->id],
            ['number' => '2a', 'marks' => '6.5', 'text' => 'Draw a hexagon', 'sub_strand_id' => $this->shapes->id],
            ['number' => '', 'marks' => '', 'text' => '', 'sub_strand_id' => ''],
        ]])->assertOk();

        $analysis->refresh();
        $this->assertSame('ready', $analysis->status);
        $assessment = Assessment::acrossSchools()->findOrFail($analysis->assessment_id);
        $this->assertSame(['exam', 'marks', 11], [$assessment->type->value, $assessment->scoring->value, $assessment->out_of]);
        Storage::disk('local')->assertMissing($paper);
        $this->assertNull($analysis->paper_paths);
    }

    public function test_marks_per_question_become_totals_and_are_checked(): void
    {
        $analysis = $this->readyExam();
        [$amani] = $this->learners;
        $q1 = ExamQuestion::query()->orderBy('sort_order')->first();

        $this->assertSame(18.0, (float) AssessmentMark::query()->where('assessment_id', $analysis->assessment_id)->where('learner_id', $amani->id)->value('mark'));

        $this->putJson(route('exams.marks.update', $analysis), ['marks' => [$amani->id => [$q1->id => '11']]])
            ->assertStatus(422)->assertJsonValidationErrors(["marks.{$amani->id}.{$q1->id}"]);
        $this->putJson(route('exams.marks.update', $analysis), ['marks' => [$amani->id => [$q1->id => '7.5']]])->assertOk();
        $this->assertSame(16.5, (float) AssessmentMark::query()->where('assessment_id', $analysis->assessment_id)->where('learner_id', $amani->id)->value('mark'));

        $this->get(route('exams.marks', $analysis))->assertOk()->assertSee('Amani Mutua');
    }

    public function test_the_metrics_are_worked_out_by_teos(): void
    {
        // An earlier CAT in the learning area: class mean 50%.
        $this->postJson(route('cats.store'), ['subject' => $this->class->id.'-'.$this->area->id, 'out_of' => 10, 'assessed_on' => '2026-09-01'])->assertOk();
        $cat = Assessment::acrossSchools()->sole();
        $this->putJson(route('assessments.marks.update', $cat), ['marks' => [$this->learners[0]->id => '6', $this->learners[1]->id => '4']])->assertOk();

        $analysis = $this->readyExam();
        $metrics = ExamMetrics::for($analysis);

        $this->assertSame(4, $metrics['entered']);
        $this->assertSame(20.0, $metrics['out_of']);
        $this->assertSame(52.5, $metrics['mean']);       // (90 + 60 + 40 + 20) / 4
        $this->assertSame(50.0, $metrics['median']);     // (40 + 60) / 2
        $this->assertSame(90.0, $metrics['highest']);
        $this->assertSame(20.0, $metrics['lowest']);
        $this->assertSame([40.0, 65.0], array_column($metrics['questions'], 'facility'));   // Q1 16/40, Q2 26/40
        $this->assertSame(['Numbers' => 40.0, 'Geometry' => 65.0], array_column($metrics['strands'], 'facility', 'name'));
        $this->assertSame(2.5, $metrics['change']);      // 52.5 - 50
        $this->assertSame(['Daudi', 'Chebet'], array_map(fn (array $row) => $row['learner']->first_name, $metrics['below']));
        $this->assertSame(['L01', 'L02', 'L03', 'L04'], array_keys($metrics['codes']));

        $this->assertSame(3.0, ExamMetrics::median([1.0, 3.0, 9.0]));
        $this->assertNull(ExamMetrics::mean([]));

        // A higher threshold catches Brian too.
        $this->putJson(route('exams.threshold', $analysis), ['threshold' => 70])->assertOk();
        $this->assertCount(3, ExamMetrics::for($analysis->fresh())['below']);

        $this->get(route('exams.show', $analysis))->assertOk()->assertSee('52.5%')->assertSee(__('exams.hardest', ['number' => '1', 'facility' => 40]))->assertSee('Daudi Mutua');
        $this->get(route('exams.print', $analysis))->assertOk()->assertSee('Geometry');
        $this->get(route('progress.learner', $this->learners[0]))->assertOk()->assertSee(route('exams.show', $analysis));
    }

    public function test_insights_get_numbers_and_codes_only_and_names_come_back_on_screen(): void
    {
        $analysis = $this->readyExam();

        Http::fake([self::ANTHROPIC => Http::response($this->claude([
            'summary' => 'The class did better on shapes than fractions.',
            'struggles' => ['Question 1 (fractions): 40%.'],
            'misconceptions' => ['Adding denominators together.'],
            'revision_focus' => ['Equivalent fractions with pictures.'],
            'groups' => [['focus' => 'More support in fractions', 'learner_codes' => ['L03', 'L04', 'L99']]],
        ]))]);

        $this->postJson(route('exams.insights', $analysis))->assertOk();

        $analysis->refresh();
        $this->assertSame('ready', $analysis->insights_status);
        $this->assertSame(['L03', 'L04'], $analysis->insights['groups'][0]['learner_codes']);

        Http::assertSent(fn (HttpRequest $request) => str_contains($request->body(), 'L04')
            && ! str_contains($request->body(), 'Mutua')
            && ! str_contains($request->body(), 'Daudi')
            && ! str_contains($request->body(), 'ADM-00'));

        $this->get(route('exams.show', $analysis))->assertOk()->assertSee('More support in fractions:')->assertSee('Chebet Mutua, Daudi Mutua');

        // Learner results follow TEOS_AI_REAL_DATA_ALLOWED: refused in production test mode.
        config(['teos.ai.real_data_allowed' => false]);
        $this->withoutMiddleware(PreventRequestForgery::class);
        $this->app['env'] = 'production';
        $this->postJson(route('exams.insights', $analysis))->assertStatus(422)->assertJsonValidationErrors(['insights']);
        $this->app['env'] = 'testing';
    }

    public function test_only_the_teachers_of_the_class_and_learning_area_see_it(): void
    {
        $analysis = $this->readyExam();

        $this->as($this->otherTeacher);
        $this->get(route('exams.show', $analysis))->assertForbidden();
        $this->putJson(route('exams.marks.update', $analysis), ['marks' => []])->assertForbidden();
        $this->get(route('exams.index'))->assertOk()->assertDontSee('Term 2 exam');

        $this->as($this->userWithRole(Role::Teacher, ['school_id' => School::factory()->claimed()->create()->id]));
        $this->get(route('exams.show', $analysis))->assertNotFound();
    }

    public function test_without_a_paper_the_teacher_types_the_questions(): void
    {
        $this->post(route('exams.store'), ['subject' => $this->class->id.'-'.$this->area->id, 'name' => 'Quiz', 'assessed_on' => '2026-09-28'], ['Accept' => 'application/json'])->assertOk();

        $analysis = ExamAnalysis::acrossSchools()->sole();
        $this->assertSame('review', $analysis->status);
        $this->get(route('exams.show', $analysis))->assertOk()->assertSee(__('exams.review_title'));
        $this->putJson(route('exams.questions.update', $analysis), ['questions' => [['number' => '1', 'marks' => '', 'text' => 'x']]])
            ->assertStatus(422)->assertJsonValidationErrors(['questions.0.marks']);
        $this->assertSame(0, AiCall::query()->count());
    }
}
