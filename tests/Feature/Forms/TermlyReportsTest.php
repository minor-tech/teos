<?php

// tests/Feature/Forms/TermlyReportsTest.php

namespace Tests\Feature\Forms;

use App\Enums\Role;
use App\Models\Assessment;
use App\Models\FormDocument;
use App\Models\Learner;
use App\Models\LearnerClass;
use App\Models\LearningArea;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\TeachingAssignment;
use App\Models\User;
use App\Support\Forms\FormCatalog;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TermlyReportsTest extends TestCase
{
    private const ANTHROPIC = 'https://api.anthropic.com/v1/messages';

    private School $school;

    private User $admin;

    private User $classTeacher;

    private User $scienceTeacher;

    private User $otherTeacher;

    private SchoolClass $class;

    private LearningArea $science;

    private LearningArea $maths;

    /** @var list<Learner> */
    private array $learners = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-09-30 10:00'));
        config(['teos.ai.provider' => 'anthropic', 'teos.ai.providers.anthropic.api_key' => 'test-key']);

        // A claimed school: the head (admin), the class teacher (teaches maths), a science teacher, and a teacher of neither.
        $this->school = School::factory()->claimed()->create();
        $this->admin = $this->userWithRole(Role::SchoolAdmin, ['school_id' => $this->school->id]);
        $this->classTeacher = $this->userWithRole(Role::Teacher, ['school_id' => $this->school->id]);
        $this->scienceTeacher = $this->userWithRole(Role::Teacher, ['school_id' => $this->school->id]);
        $this->otherTeacher = $this->userWithRole(Role::Teacher, ['school_id' => $this->school->id]);

        $this->class = (new SchoolClass)->forceFill(['school_id' => $this->school->id, 'owner_id' => $this->admin->id, 'year' => 2026, 'grade' => 8, 'class_teacher_id' => $this->classTeacher->id]);
        $this->class->save();

        foreach (['Science' => $this->scienceTeacher, 'Mathematics' => $this->classTeacher] as $name => $teacher) {
            $area = (new LearningArea)->forceFill(['school_id' => $this->school->id, 'grade' => 8, 'name' => 'Test '.$name]);
            $area->save();
            (new TeachingAssignment)->forceFill(['school_id' => $this->school->id, 'owner_id' => $this->admin->id, 'teacher_id' => $teacher->id, 'school_class_id' => $this->class->id, 'learning_area_id' => $area->id])->save();
            $name === 'Science' ? $this->science = $area : $this->maths = $area;
        }

        foreach (['Amani', 'Brian'] as $index => $name) {
            $learner = (new Learner)->forceFill(['school_id' => $this->school->id, 'owner_id' => $this->admin->id, 'admission_number' => '000'.($index + 1), 'first_name' => $name, 'last_name' => 'Wanjiru', 'gender' => 'female', 'status' => 'active', 'upi' => 'SECRET-UPI-'.$index]);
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

    private function comments(LearningArea $area): string
    {
        return route('reports.comments', ['class' => $this->class->id, 'area' => $area->id]);
    }

    public function test_a_cat_is_created_in_seconds_and_numbered(): void
    {
        $this->as($this->scienceTeacher);
        $subject = $this->class->id.'-'.$this->science->id;

        $this->get(route('cats.index'))->assertOk()->assertSee(__('assessments.cats.new'));
        $this->postJson(route('cats.store'), ['subject' => $subject, 'out_of' => 30, 'assessed_on' => '2026-09-28'])->assertOk();
        $this->postJson(route('cats.store'), ['subject' => $subject, 'out_of' => 25, 'assessed_on' => '2026-09-29'])->assertOk();

        $cats = Assessment::acrossSchools()->orderBy('id')->get();
        $this->assertSame(['CAT 1', 'CAT 2'], $cats->pluck('name')->all());
        $this->assertSame(['cat', 'cat'], $cats->map(fn ($cat) => $cat->type->value)->all());
        $this->assertSame([30, 25], $cats->pluck('out_of')->all());
        $this->get(route('cats.index'))->assertSee('CAT 2');
        $this->get(route('assessments.show', $cats->first()))->assertSee(__('assessments.fill_link'));

        // Only for classes and learning areas the teacher teaches.
        $this->postJson(route('cats.store'), ['subject' => $this->class->id.'-'.$this->maths->id, 'out_of' => 30, 'assessed_on' => '2026-09-28'])->assertForbidden();
    }

    public function test_subject_teachers_comment_the_class_teacher_approves_and_the_head_issues(): void
    {
        [$amani, $brian] = $this->learners;

        // Science results: Amani 24/30 (80%).
        $this->as($this->scienceTeacher);
        $this->postJson(route('cats.store'), ['subject' => $this->class->id.'-'.$this->science->id, 'out_of' => 30, 'assessed_on' => '2026-09-28'])->assertOk();
        $this->putJson(route('assessments.marks.update', Assessment::acrossSchools()->sole()), ['marks' => [$amani->id => '24']])->assertOk();

        // Opening their comments page starts the class's reports.
        $this->get(route('reports.index'))->assertOk()->assertSee('Test Science')->assertSee(__('forms.report.comments_progress', ['approved' => 0, 'total' => 2]));
        $this->get($this->comments($this->science))->assertOk()->assertSee('Amani Wanjiru')->assertSee('80%');
        $this->assertSame(2, FormDocument::acrossSchools()->where('form_key', FormCatalog::TERMLY_REPORT)->count());

        $this->putJson($this->comments($this->science), ['comments' => [
            $amani->id => ['text' => 'Amani explains experiments clearly. Next: label diagrams fully.', 'approved' => '1'],
            $brian->id => ['text' => 'Brian takes part in practicals.', 'approved' => '0'],
        ]])->assertOk();

        // Not their learning area, or not their class: refused.
        $this->get($this->comments($this->maths))->assertForbidden();
        $this->as($this->otherTeacher);
        $this->get($this->comments($this->science))->assertForbidden();

        // The class teacher sees the progress and can't approve Brian's report until the science comment is approved.
        $this->as($this->classTeacher);
        $this->get(route('forms.show', ['form' => FormCatalog::TERMLY_REPORT, 'class' => $this->class->id]))
            ->assertOk()->assertSee(__('forms.report.comments_progress', ['approved' => 1, 'total' => 4]));
        $brianReport = FormDocument::acrossSchools()->where('learner_id', $brian->id)->sole();
        $this->postJson(route('forms.document.approve', $brianReport))->assertStatus(422)->assertJsonValidationErrors(['form']);

        $amaniReport = FormDocument::acrossSchools()->where('learner_id', $amani->id)->sole();
        $this->get(route('forms.document', $amaniReport))->assertOk()->assertSee('Amani explains experiments clearly.');

        // The head can't issue before the class teacher approves.
        $this->as($this->admin);
        $this->postJson(route('forms.document.issue', $amaniReport))->assertStatus(422)->assertJsonValidationErrors(['form']);

        $this->as($this->classTeacher);
        $this->postJson(route('forms.document.approve', $amaniReport))->assertOk();
        $this->assertArrayHasKey('class_approved', $amaniReport->fresh()->data);

        // A change after approval needs approving again.
        $this->putJson(route('forms.document.update', $amaniReport), ['areas' => [$this->maths->id => ['text' => 'Good with fractions.', 'approved' => '1']]])->assertOk();
        $this->assertArrayNotHasKey('class_approved', $amaniReport->fresh()->data);
        $this->postJson(route('forms.document.approve', $amaniReport))->assertOk();

        // Class teachers don't issue in a claimed school; the head does, and the results are kept as issued.
        $this->postJson(route('forms.document.issue', $amaniReport))->assertForbidden();
        $this->as($this->admin);
        $this->postJson(route('forms.document.issue', $amaniReport))->assertOk();
        $issued = $amaniReport->fresh();
        $this->assertSame('issued', $issued->status);
        $this->assertStringStartsWith('RPT-2026-', $issued->issue_number);
        $science = collect($issued->data['area_results'])->firstWhere('id', $this->science->id);
        $this->assertSame(['EE', 80.0], [$science['level'], (float) $science['percent']]);

        $this->get(route('forms.document.print', $issued))->assertOk()->assertSee('Test Science')->assertSee('Amani explains experiments clearly.')->assertSee('Good with fractions.');

        // An issued report's comment can't be changed from the comments page.
        $this->as($this->scienceTeacher);
        $this->putJson($this->comments($this->science), ['comments' => [$amani->id => ['text' => 'Changed', 'approved' => '1']]])->assertOk();
        $this->assertSame('Amani explains experiments clearly. Next: label diagrams fully.', $issued->fresh()->data['areas'][$this->science->id]['text']);
    }

    public function test_ai_drafts_one_areas_comments_from_first_names_and_levels_only(): void
    {
        $this->as($this->scienceTeacher);
        $this->get($this->comments($this->science))->assertOk();

        Http::fake([self::ANTHROPIC => Http::sequence()
            ->push($this->claude(['area_'.$this->science->id => 'Amani enjoys investigations. Next: record results in a table.']))
            ->push($this->claude(['area_'.$this->science->id => 'Brian asks good questions. Next: finish each write-up.']))]);

        $this->postJson(route('reports.comments.draft', ['class' => $this->class->id, 'area' => $this->science->id]))->assertOk();

        $amani = FormDocument::acrossSchools()->where('learner_id', $this->learners[0]->id)->sole();
        $entry = $amani->data['areas'][$this->science->id];
        $this->assertSame(['Amani enjoys investigations. Next: record results in a table.', false, true], [$entry['text'], $entry['approved'], $entry['drafted']]);
        // Only this area was asked for; the class teacher's texts are left alone.
        $this->assertArrayNotHasKey('class_teacher_comment', $amani->data['ai'] ?? []);

        Http::assertSent(fn (HttpRequest $request) => str_contains($request->body(), 'area_'.$this->science->id)
            && ! str_contains($request->body(), 'area_'.$this->maths->id)
            && ! str_contains($request->body(), 'Wanjiru')
            && ! str_contains($request->body(), 'SECRET-UPI')
            && ! str_contains($request->body(), '0001'));
    }

    /**
     * @param  array<string, string>  $texts
     * @return array<string, mixed>
     */
    private function claude(array $texts): array
    {
        return [
            'type' => 'message', 'model' => 'claude-sonnet-5', 'stop_reason' => 'end_turn', 'usage' => ['input_tokens' => 500, 'output_tokens' => 100],
            'content' => [['type' => 'text', 'text' => json_encode(['texts' => $texts])]],
        ];
    }
}
