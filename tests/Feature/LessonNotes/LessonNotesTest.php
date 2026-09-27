<?php

// tests/Feature/LessonNotes/LessonNotesTest.php

namespace Tests\Feature\LessonNotes;

use App\Enums\Role;
use App\Models\AiCall;
use App\Models\LearningArea;
use App\Models\LessonNote;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Strand;
use App\Models\SubStrand;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LessonNotesTest extends TestCase
{
    private const ANTHROPIC = 'https://api.anthropic.com/v1/messages';

    private School $school;

    private User $teacher;

    private User $colleague;

    private SchoolClass $class;

    private LearningArea $area;

    private SubStrand $subStrand;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-09-30 10:00'));
        Storage::fake('local');
        config(['teos.ai.provider' => 'anthropic', 'teos.ai.providers.anthropic.api_key' => 'test-key']);

        $this->school = School::factory()->claimed()->create();
        $admin = $this->userWithRole(Role::SchoolAdmin, ['school_id' => $this->school->id]);
        $this->teacher = $this->userWithRole(Role::Teacher, ['school_id' => $this->school->id]);
        $this->colleague = $this->userWithRole(Role::Teacher, ['school_id' => $this->school->id]);

        $this->class = (new SchoolClass)->forceFill(['school_id' => $this->school->id, 'owner_id' => $admin->id, 'year' => 2026, 'grade' => 7]);
        $this->class->save();
        $this->area = (new LearningArea)->forceFill(['school_id' => $this->school->id, 'grade' => 7, 'name' => 'Test Mathematics']);
        $this->area->save();
        $strand = (new Strand)->forceFill(['learning_area_id' => $this->area->id, 'number' => '1.0', 'name' => 'Numbers']);
        $strand->save();
        $this->subStrand = (new SubStrand)->forceFill(['strand_id' => $strand->id, 'number' => '1.3', 'name' => 'Fractions']);
        $this->subStrand->save();
        (new TeachingAssignment)->forceFill(['school_id' => $this->school->id, 'owner_id' => $admin->id, 'teacher_id' => $this->teacher->id, 'school_class_id' => $this->class->id, 'learning_area_id' => $this->area->id])->save();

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
     * @return array<string, mixed>
     */
    private function claude(bool $fromMaterial = false): array
    {
        return [
            'type' => 'message', 'model' => 'claude-sonnet-5', 'stop_reason' => 'end_turn', 'usage' => ['input_tokens' => 900, 'output_tokens' => 1500],
            'content' => [['type' => 'text', 'text' => json_encode([
                'title' => 'Adding fractions',
                'introduction' => 'Fractions show parts of a whole.',
                'sections' => [
                    ['heading' => 'Same denominators <script>alert(1)</script>', 'paragraphs' => ['Add the numerators and keep the denominator.'], 'points' => ['1/4 + 2/4 = 3/4'], 'from_material' => $fromMaterial],
                ],
                'examples' => ['Sharing a chapati among 4 friends.'],
                'activities' => ['In pairs, fold paper into quarters.'],
                'questions' => [['question' => 'What is 1/5 + 2/5?', 'answer' => '3/5']],
            ])]],
        ];
    }

    private function generate(array $extra = []): LessonNote
    {
        $this->post(route('lesson-notes.store'), [
            'subject' => $this->class->id.'-'.$this->area->id,
            'sub_strand_id' => $this->subStrand->id,
            'topic' => 'Adding fractions with the same denominator',
            'preferences' => ['style' => 'summary', 'language' => 'learners', 'examples' => '1', 'activities' => '0', 'questions' => '1', 'length' => 'short'],
            ...$extra,
        ], ['Accept' => 'application/json'])->assertOk();

        return LessonNote::acrossSchools()->latest('id')->firstOrFail();
    }

    public function test_notes_are_generated_from_the_curriculum_and_marked_ai_drafted(): void
    {
        Http::fake([self::ANTHROPIC => Http::response($this->claude())]);

        $this->get(route('lesson-notes.create', ['subject' => $this->class->id.'-'.$this->area->id]))->assertOk()->assertSee('1.3 Fractions');
        $note = $this->generate();

        $this->assertSame('ready', $note->status);
        $this->assertTrue($note->ai_drafted);
        $this->assertStringContainsString('<h2>Same denominators &lt;script&gt;alert(1)&lt;/script&gt;</h2>', $note->content);
        $this->assertStringContainsString('<strong>Answer:</strong> 3/5', $note->content);
        $this->assertSame('summary', $this->teacher->fresh()->lesson_note_preferences['style']);
        $this->assertFalse($this->teacher->fresh()->lesson_note_preferences['activities']);

        Http::assertSent(fn (HttpRequest $request) => str_contains($request->body(), 'Fractions') && str_contains($request->body(), 'Test Mathematics') && str_contains($request->body(), 'Grade 7'));
        $this->assertSame('lesson_notes.generate', AiCall::query()->sole()->feature);

        $this->get(route('lesson-notes.show', $note))->assertOk()->assertSee(__('lesson_notes.ai_drafted'))->assertDontSee('<script>alert(1)</script>', false);
        $this->get(route('lesson-notes.print', $note))->assertOk()->assertSee(__('lesson_notes.print_ai'));
        $this->get(route('lesson-notes.index', ['q' => 'fractions']))->assertOk()->assertSee('Adding fractions with the same denominator');
        $this->get(route('lesson-notes.index', ['q' => 'photosynthesis']))->assertOk()->assertDontSee('Adding fractions with the same denominator');
    }

    public function test_no_learner_data_is_involved_so_it_works_in_test_mode(): void
    {
        config(['teos.ai.real_data_allowed' => false]);
        $this->withoutMiddleware(PreventRequestForgery::class);
        $this->app['env'] = 'production';
        Http::fake([self::ANTHROPIC => Http::response($this->claude())]);

        $note = $this->generate();
        $this->app['env'] = 'testing';

        $this->assertSame('ready', $note->status);
    }

    public function test_uploaded_material_grounds_the_notes_and_is_deleted_after_seven_days(): void
    {
        Http::fake([self::ANTHROPIC => Http::response($this->claude(fromMaterial: true))]);

        $note = $this->generate(['material' => [UploadedFile::fake()->image('page-12.jpg', 800, 1000)]]);

        $this->assertTrue($note->from_material);
        $this->assertSame(['page-12.jpg'], $note->material_names);
        Storage::disk('local')->assertExists($note->material_paths[0]);
        $this->assertStringContainsString(__('lesson_notes.from_material_mark'), $note->content);
        Http::assertSent(fn (HttpRequest $request) => str_contains($request->body(), '"type":"image"'));

        $this->travel(8)->days();
        $this->artisan('teos:prune-teaching-materials')->assertSuccessful();
        Storage::disk('local')->assertMissing($note->material_paths[0]);
        $this->assertNotNull($note->fresh()->materials_deleted_at);
    }

    public function test_an_edit_is_cleaned_and_ends_the_ai_draft_mark(): void
    {
        Http::fake([self::ANTHROPIC => Http::response($this->claude())]);
        $note = $this->generate();

        $this->putJson(route('lesson-notes.update', $note), [
            'topic' => 'Adding fractions',
            'content' => '<h2 onclick="steal()">Warm-up</h2><p style="color:red">Count in <b>halves</b>.</p><script>alert(1)</script><img src=x onerror=alert(2)><a href="javascript:x">link</a>',
        ])->assertOk();

        $note->refresh();
        $this->assertSame('<h2>Warm-up</h2><p>Count in <b>halves</b>.</p>link', $note->content);
        $this->assertFalse($note->ai_drafted);

        $this->putJson(route('lesson-notes.update', $note), ['topic' => 'Adding fractions', 'content' => '<p> </p>'])->assertStatus(422)->assertJsonValidationErrors(['content']);
    }

    public function test_notes_are_private_until_shared_and_colleagues_only_read_them(): void
    {
        Http::fake([self::ANTHROPIC => Http::response($this->claude())]);
        $note = $this->generate();

        $this->as($this->colleague);
        $this->get(route('lesson-notes.show', $note))->assertNotFound();
        $this->get(route('lesson-notes.index', ['scope' => 'shared']))->assertOk()->assertDontSee('Adding fractions with the same denominator');

        $this->as($this->teacher);
        $this->putJson(route('lesson-notes.update', $note), ['topic' => $note->topic, 'content' => $note->content, 'shared' => '1'])->assertOk();
        $this->assertTrue($note->fresh()->ai_drafted);

        $this->as($this->colleague);
        $this->get(route('lesson-notes.index', ['scope' => 'shared']))->assertOk()->assertSee('Adding fractions with the same denominator');
        $this->get(route('lesson-notes.show', $note))->assertOk()->assertSee(__('lesson_notes.read_only', ['name' => $this->teacher->name]));
        $this->get(route('lesson-notes.print', $note))->assertOk();
        $this->putJson(route('lesson-notes.update', $note), ['topic' => 'Mine now', 'content' => '<p>x</p>'])->assertForbidden();
        $this->deleteJson(route('lesson-notes.destroy', $note))->assertForbidden();
        $this->postJson(route('lesson-notes.again', $note), ['preferences' => ['style' => 'detailed', 'language' => 'teacher', 'length' => 'long']])->assertForbidden();

        // Another school never sees it.
        $this->as($this->userWithRole(Role::Teacher, ['school_id' => School::factory()->claimed()->create()->id]));
        $this->get(route('lesson-notes.show', $note))->assertNotFound();
    }

    public function test_generate_again_makes_new_notes_and_keeps_the_first(): void
    {
        Http::fake([self::ANTHROPIC => Http::response($this->claude())]);
        $note = $this->generate();
        $this->putJson(route('lesson-notes.update', $note), ['topic' => $note->topic, 'content' => '<p>My own version.</p>'])->assertOk();

        $this->postJson(route('lesson-notes.again', $note), ['preferences' => ['style' => 'detailed', 'language' => 'teacher', 'examples' => '1', 'activities' => '1', 'questions' => '0', 'length' => 'long']])->assertOk();

        $again = LessonNote::acrossSchools()->latest('id')->firstOrFail();
        $this->assertNotSame($note->id, $again->id);
        $this->assertSame(['detailed', 'long'], [$again->preferences['style'], $again->preferences['length']]);
        $this->assertSame('<p>My own version.</p>', $note->fresh()->content);
        $this->assertSame($note->sub_strand_id, $again->sub_strand_id);
    }
}
