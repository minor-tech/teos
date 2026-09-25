<?php

// tests/Feature/Scans/ScanPipelineTest.php

namespace Tests\Feature\Scans;

use App\Enums\Role;
use App\Enums\ScanStatus;
use App\Models\AiCall;
use App\Models\Learner;
use App\Models\Scan;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\User;
use App\Support\Scans\ScanAllowance;
use App\Support\Scans\ScanImages;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * The scan pipeline with the AI faked: no test ever calls Anthropic. The photos are synthetic
 * (tests/Fixtures/scans, made-up names).
 */
class ScanPipelineTest extends TestCase
{
    private const API = 'https://api.anthropic.com/v1/messages';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        // These tests use the Anthropic driver; tests/Feature/Scans/AiProvidersTest.php covers NVIDIA and Gemini.
        config(['teos.ai.provider' => 'anthropic', 'teos.ai.providers.anthropic.api_key' => 'test-key', 'teos.ai.providers.anthropic.model' => 'claude-opus-5']);
    }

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

    private function photo(string $name = 'class-list-typed.jpg'): UploadedFile
    {
        $copy = tempnam(sys_get_temp_dir(), 'teos').'.jpg';
        copy(base_path('tests/Fixtures/scans/'.$name), $copy);

        return new UploadedFile($copy, $name, 'image/jpeg', null, true);
    }

    private function send(SchoolClass $class, array $photos = []): TestResponse
    {
        return $this->post(route('scans.store'), [
            'kind' => 'class_list',
            'class_id' => $class->id,
            'photos' => $photos ?: [$this->photo()],
        ], ['Accept' => 'application/json']);
    }

    /**
     * An Anthropic Messages API reply whose text block holds the given JSON answer.
     *
     * @param  array<string, mixed>  $answer
     * @param  array<string, mixed>  $extra
     */
    private function reply(array $answer, array $extra = []): array
    {
        return [
            'id' => 'msg_test',
            'type' => 'message',
            'role' => 'assistant',
            'model' => 'claude-opus-5',
            'content' => [
                ['type' => 'thinking', 'thinking' => '', 'signature' => 'sig'],
                ['type' => 'text', 'text' => json_encode($answer)],
            ],
            'stop_reason' => 'end_turn',
            'usage' => ['input_tokens' => 1000, 'output_tokens' => 500],
            ...$extra,
        ];
    }

    private function classListAnswer(): array
    {
        return [
            'learners' => [
                ['admission_number' => '0457', 'full_name' => 'Amani Achieng Otieno', 'gender' => 'F', 'unsure' => []],
                ['admission_number' => '0458', 'full_name' => 'Brian Kiprop', 'gender' => 'M', 'unsure' => ['admission_number']],
                ['admission_number' => '0459', 'full_name' => 'Wanjiru Kamau', 'gender' => '', 'unsure' => ['gender']],
            ],
            'note' => '',
        ];
    }

    private function scan(): Scan
    {
        return Scan::acrossSchools()->latest('id')->firstOrFail();
    }

    // --- The whole way through ----------------------------------------------------------------

    public function test_a_class_list_photo_becomes_learners_after_one_review(): void
    {
        Http::fake([self::API => Http::response($this->reply($this->classListAnswer()))]);
        $teacher = $this->signInAsTeacher();
        $class = $this->addClass();

        $this->get(route('scans.create', ['kind' => 'class_list', 'class' => $class->id]))->assertOk()
            ->assertSee(__('scans.allowance', ['remaining' => 200, 'total' => 200]));

        $this->send($class)->assertOk()->assertJson(['redirect' => route('scans.show', $this->scan())]);

        // Read (the queue runs at once in tests), photos deleted, cost logged.
        $scan = $this->scan();
        $this->assertSame(ScanStatus::Ready, $scan->status);
        $this->assertNull($scan->images);
        $this->assertSame([], Storage::disk('local')->allFiles('scans'));

        $call = AiCall::query()->sole();
        $this->assertSame(['scan.class_list', 'claude-opus-5', 'ok', 1000, 500], [$call->feature, $call->model, $call->status, $call->input_tokens, $call->output_tokens]);
        $this->assertSame(1000 * 5 + 500 * 25, $call->cost_micro_usd);
        $this->assertSame([$teacher->id, $teacher->school_id], [$call->user_id, $call->school_id]);

        // What was sent: the photo and the instructions, structured output, the key in a header.
        Http::assertSent(function (Request $request) {
            $body = $request->data();

            return $request->hasHeader('x-api-key', 'test-key')
                && $request->hasHeader('anthropic-version', '2023-06-01')
                && $body['model'] === 'claude-opus-5'
                && $body['messages'][0]['content'][0]['type'] === 'image'
                && $body['messages'][0]['content'][0]['source']['media_type'] === 'image/jpeg'
                && $body['output_config']['format']['type'] === 'json_schema'
                && $body['output_config']['effort'] === 'medium'
                && $body['fallbacks'] === 'default';
        });

        // The review: rows as read, unsure values highlighted, nothing saved yet.
        $this->get(route('scans.show', $scan))->assertOk()
            ->assertSee('value="Amani"', false)
            ->assertSee('is-doubtful', false)
            ->assertSee(trans_choice('scans.doubtful_rows', 2, ['count' => 2]));
        $this->assertSame(0, Learner::acrossSchools()->count());

        // The teacher fixes the missing gender and saves.
        $rows = [
            ['admission_number' => '0457', 'first_name' => 'Amani', 'middle_name' => 'Achieng', 'last_name' => 'Otieno', 'gender' => 'female', 'include' => '1'],
            ['admission_number' => '0458', 'first_name' => 'Brian', 'middle_name' => '', 'last_name' => 'Kiprop', 'gender' => 'male', 'include' => '1'],
            ['admission_number' => '0459', 'first_name' => 'Wanjiru', 'middle_name' => '', 'last_name' => 'Kamau', 'gender' => '', 'include' => '1'],
        ];
        $this->postJson(route('scans.confirm', $scan), ['rows' => $rows])->assertStatus(422)->assertJsonValidationErrors('rows.2.gender');

        $rows[2]['gender'] = 'female';
        $this->postJson(route('scans.confirm', $scan), ['rows' => $rows])->assertOk()->assertJson(['redirect' => route('learners.index', ['class' => $class->id])]);

        $this->assertSame(['0457', '0458', '0459'], Learner::acrossSchools()->orderBy('id')->pluck('admission_number')->all());
        $this->assertSame(ScanStatus::Saved, $scan->fresh()->status);
        $this->assertNull($scan->fresh()->result, 'What was read is cleared once saved.');

        $this->postJson(route('scans.confirm', $scan), ['rows' => $rows])->assertStatus(422);
        $this->assertSame(199, ScanAllowance::remaining($teacher), 'The one page read counts against the allowance.');
    }

    // --- When there's no AI -------------------------------------------------------------------

    public function test_without_a_key_scanning_says_it_is_not_set_up(): void
    {
        Http::fake();
        config(['teos.ai.providers.anthropic.api_key' => '']);
        $this->signInAsTeacher();
        $class = $this->addClass();

        $this->get(route('scans.create', ['class' => $class->id]))->assertOk()
            ->assertSee(__('scans.errors.not_configured'))
            ->assertDontSee(__('scans.read_photos'));

        $this->send($class)->assertStatus(422)->assertJsonValidationErrors(['photos' => __('scans.errors.not_configured')]);
        $this->assertSame(0, Scan::acrossSchools()->count());
        Http::assertNothingSent();
    }

    public function test_the_monthly_budget_and_the_teachers_allowance_are_enforced(): void
    {
        Http::fake([self::API => Http::response($this->reply($this->classListAnswer()))]);
        $this->signInAsTeacher();
        $class = $this->addClass();

        config(['teos.scans.pages_per_term' => 2]);
        $this->send($class, [$this->photo(), $this->photo(), $this->photo()])->assertStatus(422)->assertJsonValidationErrors('photos');
        $this->send($class, [$this->photo(), $this->photo()])->assertOk();
        $this->send($class)->assertStatus(422)->assertJsonValidationErrors('photos');

        config(['teos.scans.pages_per_term' => 100, 'teos.ai.monthly_budget_usd' => 0.01]);
        $this->send($class)->assertStatus(422)->assertJsonValidationErrors(['photos' => __('scans.errors.over_budget')]);
    }

    // --- When the AI doesn't give a usable answer ---------------------------------------------

    public function test_a_busy_ai_is_tried_again_later_and_the_photos_are_kept(): void
    {
        Http::fake([self::API => Http::response(['type' => 'error', 'error' => ['type' => 'overloaded_error', 'message' => 'Overloaded']], 529)]);
        $this->signInAsTeacher();
        $this->send($this->addClass())->assertOk();

        $scan = $this->scan();
        $this->assertSame(ScanStatus::Waiting, $scan->status);
        $this->assertSame(__('scans.errors.trying_again'), $scan->error);
        $this->assertTrue($scan->hasImages());
        $this->assertSame('failed', AiCall::query()->sole()->status);
    }

    public function test_a_failed_reading_can_be_tried_again_or_typed_instead(): void
    {
        Http::fakeSequence(self::API)
            ->push(['type' => 'error', 'error' => ['type' => 'invalid_request_error', 'message' => 'bad']], 400)
            ->push($this->reply($this->classListAnswer()));
        $this->signInAsTeacher();
        $class = $this->addClass();
        $this->send($class)->assertOk();

        $scan = $this->scan();
        $this->assertSame(ScanStatus::Failed, $scan->status);
        $this->get(route('scans.show', $scan))->assertOk()
            ->assertSee(__('scans.errors.failed'))
            ->assertSee(__('scans.retry'))
            ->assertSee(route('learners.import', ['via' => 'paste', 'class' => $class->id]));

        $this->postJson(route('scans.retry', $scan))->assertOk();
        $this->assertSame(ScanStatus::Ready, $scan->fresh()->status);
        $this->assertSame(2, AiCall::query()->count());
    }

    public function test_refusals_and_answers_that_fail_the_checks_are_not_shown(): void
    {
        Http::fakeSequence(self::API)
            ->push($this->reply([], ['stop_reason' => 'refusal', 'stop_details' => ['type' => 'refusal', 'category' => null]]))
            ->push($this->reply(['learners' => [['admission_number' => '1', 'full_name' => 'X', 'gender' => 'Q', 'unsure' => []]], 'note' => '']))
            ->push(['type' => 'message', 'model' => 'claude-opus-5', 'content' => [['type' => 'text', 'text' => 'not json']], 'stop_reason' => 'end_turn', 'usage' => ['input_tokens' => 10, 'output_tokens' => 5]]);
        $this->signInAsTeacher();
        $class = $this->addClass();

        foreach ([__('scans.errors.refused'), __('scans.errors.invalid'), __('scans.errors.invalid')] as $expected) {
            $this->send($class)->assertOk();
            $this->assertSame([ScanStatus::Failed, $expected], [$this->scan()->status, $this->scan()->error]);
            $this->assertNull($this->scan()->result);
        }

        $this->assertSame(['refused', 'ok', 'invalid'], AiCall::query()->orderBy('id')->pluck('status')->all());
    }

    // --- Privacy and access -------------------------------------------------------------------

    public function test_a_scan_is_private_to_the_teacher_who_took_it(): void
    {
        Http::fake([self::API => Http::response($this->reply($this->classListAnswer()))]);
        $school = School::factory()->claimed()->create();
        $admin = $this->signInAsSchoolAdmin($school);
        $class = $this->addClass();
        $this->send($class)->assertOk();
        $scan = $this->scan();
        $this->assertSame($admin->id, $scan->user_id);

        // A confirmed teacher of the school: can't see it, and can't scan learners into the school list.
        $this->switchTo($this->userWithRole(Role::Teacher, ['school_id' => $school->id]));
        $this->get(route('scans.show', $scan))->assertNotFound();
        $this->getJson(route('scans.status', $scan))->assertNotFound();
        $this->postJson(route('scans.confirm', $scan), ['rows' => []])->assertNotFound();
        $this->deleteJson(route('scans.destroy', $scan))->assertNotFound();
        $this->get(route('scans.index'))->assertOk()->assertSee(__('scans.none'));
        $this->send($class)->assertForbidden();

        // The super admin has no scan pages at all.
        $this->switchTo($this->userWithRole(Role::SuperAdmin));
        $this->get(route('scans.index'))->assertForbidden();
    }

    public function test_cancelling_deletes_the_photos_and_the_reading(): void
    {
        Http::fake([self::API => Http::response(['error' => ['type' => 'overloaded_error']], 529)]);
        $this->signInAsTeacher();
        $this->send($this->addClass())->assertOk();
        $scan = $this->scan();
        $this->assertNotSame([], Storage::disk('local')->allFiles('scans'));

        $this->deleteJson(route('scans.destroy', $scan))->assertOk();

        $this->assertSame(ScanStatus::Cancelled, $scan->fresh()->status);
        $this->assertSame([], Storage::disk('local')->allFiles('scans'));
    }

    public function test_photos_and_unsaved_readings_are_pruned_after_seven_days(): void
    {
        Http::fakeSequence(self::API)
            ->push(['error' => ['type' => 'overloaded_error']], 529)
            ->push($this->reply($this->classListAnswer()));
        $this->signInAsTeacher();
        $this->send($this->addClass())->assertOk();
        $old = $this->scan();

        $this->travel(8)->days();
        $this->send(SchoolClass::acrossSchools()->firstOrFail())->assertOk();
        $ready = $this->scan();

        $this->artisan('teos:prune-scans')->assertSuccessful();

        $this->assertSame([ScanStatus::Cancelled, null], [$old->fresh()->status, $old->fresh()->images]);
        $this->assertSame(ScanStatus::Ready, $ready->fresh()->status, 'Recent scans are untouched.');
        $this->assertSame([], Storage::disk('local')->allFiles('scans'));
    }

    public function test_big_photos_are_shrunk_before_they_are_stored(): void
    {
        $big = imagecreatetruecolor(4000, 3000);
        $file = tempnam(sys_get_temp_dir(), 'teos').'.jpg';
        imagejpeg($big, $file);

        $path = ScanImages::store(new UploadedFile($file, 'big.jpg', 'image/jpeg', null, true), 1);
        [$width, $height] = getimagesizefromstring((string) Storage::disk('local')->get($path));

        $this->assertSame([1600, 1200], [$width, $height]);
    }

    public function test_the_cost_covers_every_attempt_and_unknown_models_are_priced_high(): void
    {
        Http::fake([self::API => Http::response($this->reply($this->classListAnswer(), [
            'model' => 'claude-some-future-model',
            'usage' => ['input_tokens' => 100, 'output_tokens' => 10, 'iterations' => [
                ['type' => 'message', 'input_tokens' => 1000, 'output_tokens' => 0],
                ['type' => 'fallback_message', 'input_tokens' => 100, 'output_tokens' => 10],
            ]],
        ]))]);
        $this->signInAsTeacher();
        $this->send($this->addClass())->assertOk();

        $call = AiCall::query()->sole();
        $this->assertSame([1100, 10, 'claude-some-future-model'], [$call->input_tokens, $call->output_tokens, $call->model]);
        $this->assertSame(1100 * 5 + 10 * 25, $call->cost_micro_usd);
    }

    public function test_bad_uploads_are_refused(): void
    {
        Http::fake();
        $this->signInAsTeacher();
        $class = $this->addClass();

        $this->send($class, [UploadedFile::fake()->create('list.pdf', 10, 'application/pdf')])->assertStatus(422)->assertJsonValidationErrors('photos.0');
        $this->post(route('scans.store'), ['kind' => 'class_list', 'class_id' => $class->id], ['Accept' => 'application/json'])->assertStatus(422)->assertJsonValidationErrors('photos');
        $this->send($class, array_fill(0, 11, $this->photo()))->assertStatus(422)->assertJsonValidationErrors('photos');
        $this->post(route('scans.store'), ['kind' => 'class_list', 'class_id' => 999, 'photos' => [$this->photo()]], ['Accept' => 'application/json'])->assertStatus(422)->assertJsonValidationErrors('class_id');
        Http::assertNothingSent();
    }
}
