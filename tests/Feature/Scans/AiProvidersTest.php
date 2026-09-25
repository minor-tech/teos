<?php

// tests/Feature/Scans/AiProvidersTest.php

namespace Tests\Feature\Scans;

use App\Enums\ScanStatus;
use App\Models\AiCall;
use App\Models\Learner;
use App\Models\Scan;
use App\Models\SchoolClass;
use App\Services\Ai\AiClient;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Scanning works the same whichever provider reads the photos (NVIDIA, Gemini, Anthropic): same
 * JSON, same checks, same review. Every provider is faked; no test calls a real API.
 */
class AiProvidersTest extends TestCase
{
    private const NVIDIA = 'https://integrate.api.nvidia.com/v1/chat/completions';

    private const GEMINI = 'https://generativelanguage.googleapis.com/v1beta/openai/chat/completions';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        config([
            'teos.ai.providers.nvidia.api_key' => 'nvapi-test',
            'teos.ai.providers.gemini.api_key' => 'gemini-test',
        ]);
    }

    private function classWithTeacher(): SchoolClass
    {
        $this->signInAsTeacher();
        $this->postJson('/classes', ['grade' => 7, 'stream' => 'East', 'year' => 2026])->assertOk();

        return SchoolClass::acrossSchools()->sole();
    }

    private function photo(): UploadedFile
    {
        $copy = tempnam(sys_get_temp_dir(), 'teos').'.jpg';
        copy(base_path('tests/Fixtures/scans/class-list-handwritten.jpg'), $copy);

        return new UploadedFile($copy, 'list.jpg', 'image/jpeg', null, true);
    }

    private function send(SchoolClass $class, int $photos = 1): TestResponse
    {
        return $this->post(route('scans.store'), [
            'kind' => 'class_list',
            'class_id' => $class->id,
            'photos' => array_map(fn () => $this->photo(), range(1, $photos)),
        ], ['Accept' => 'application/json']);
    }

    /**
     * An OpenAI-style chat completion reply.
     */
    private function chat(string $content, string $model, string $finish = 'stop', int $in = 1200, int $out = 300): array
    {
        return [
            'id' => 'chatcmpl-test',
            'object' => 'chat.completion',
            'model' => $model,
            'choices' => [['index' => 0, 'message' => ['role' => 'assistant', 'content' => $content], 'finish_reason' => $finish]],
            'usage' => ['prompt_tokens' => $in, 'completion_tokens' => $out, 'total_tokens' => $in + $out],
        ];
    }

    private function answer(array $learners): string
    {
        return json_encode(['learners' => $learners, 'note' => '']);
    }

    private function learner(string $adm, string $name, string $gender = 'F', array $unsure = []): array
    {
        return ['admission_number' => $adm, 'full_name' => $name, 'gender' => $gender, 'unsure' => $unsure];
    }

    // --- NVIDIA (the default) ------------------------------------------------------------------

    public function test_nvidia_reads_each_page_in_its_own_call_and_logs_tokens_at_no_cost(): void
    {
        $model = 'meta/llama-3.2-90b-vision-instruct';
        Http::fakeSequence(self::NVIDIA)
            // Models asked through the instructions sometimes wrap the JSON in fences and words.
            ->push($this->chat("Here is the list:\n```json\n".$this->answer([$this->learner('0457', 'Amani Otieno'), $this->learner('0458', 'Brian Kiprop', 'M', ['gender'])])."\n```", $model))
            ->push($this->chat($this->answer([$this->learner('0459', 'Wanjiru Kamau')]), $model, in: 1100, out: 150));

        $class = $this->classWithTeacher();
        $this->send($class, photos: 2)->assertOk();

        $scan = Scan::acrossSchools()->sole();
        $this->assertSame(ScanStatus::Ready, $scan->status);
        $this->assertSame(['0457', '0458', '0459'], array_column($scan->result['rows'], 'admission_number'), 'Page 2 follows page 1.');

        Http::assertSentCount(2);
        Http::assertSent(function (Request $request) use ($model) {
            $body = $request->data();
            $parts = $body['messages'][0]['content'];

            // One user message: the photo first, then the instructions ending with the JSON shape wanted.
            return $request->hasHeader('Authorization', 'Bearer nvapi-test')
                && $body['model'] === $model
                && count($body['messages']) === 1
                && count(array_filter($parts, fn ($part) => $part['type'] === 'image_url')) === 1
                && str_starts_with($parts[0]['image_url']['url'], 'data:image/jpeg;base64,')
                && str_contains($parts[1]['text'], 'Copy exactly what is written')
                && str_ends_with($parts[1]['text'], '{"learners":[{"admission_number":"...","full_name":"...","gender":"M","unsure":[]}],"note":"..."}')
                && ! isset($body['response_format']);
        });

        $calls = AiCall::query()->orderBy('id')->get();
        $this->assertSame([['nvidia', $model, 'ok', 1200, 300, 0], ['nvidia', $model, 'ok', 1100, 150, 0]], $calls->map(fn ($call) => [
            $call->provider, $call->model, $call->status, $call->input_tokens, $call->output_tokens, $call->cost_micro_usd,
        ])->all());

        // The same review screen and save as every other provider.
        $this->get(route('scans.show', $scan))->assertOk()->assertSee('value="Amani"', false)->assertSee('is-doubtful', false);
        $this->postJson(route('scans.confirm', $scan), ['rows' => [
            ['admission_number' => '0457', 'first_name' => 'Amani', 'middle_name' => '', 'last_name' => 'Otieno', 'gender' => 'female', 'include' => '1'],
        ]])->assertOk();
        $this->assertSame(1, Learner::acrossSchools()->count());
    }

    public function test_nvidia_answers_that_are_cut_off_filtered_or_not_json_fail_cleanly(): void
    {
        $model = 'meta/llama-3.2-90b-vision-instruct';
        Http::fakeSequence(self::NVIDIA)
            ->push($this->chat('{"learners": [', $model, finish: 'length'))
            ->push($this->chat('', $model, finish: 'content_filter'))
            ->push($this->chat('I cannot see a list in this photo.', $model))
            ->push($this->chat('There is nothing to convert.', $model)) // the follow-up doesn't help either
            ->push($this->chat($this->answer([$this->learner('1', 'X', 'Q')]), $model)); // fails the reader's checks
        $class = $this->classWithTeacher();

        foreach ([__('scans.errors.invalid'), __('scans.errors.refused'), __('scans.errors.invalid'), __('scans.errors.invalid')] as $expected) {
            $this->send($class)->assertOk();
            $scan = Scan::acrossSchools()->latest('id')->first();
            $this->assertSame([ScanStatus::Failed, $expected], [$scan->status, $scan->error]);
        }

        $this->assertSame(['invalid', 'refused', 'invalid', 'invalid', 'ok'], AiCall::query()->orderBy('id')->pluck('status')->all());
    }

    public function test_a_prose_answer_is_turned_into_json_by_one_text_only_follow_up(): void
    {
        $model = 'meta/llama-3.2-11b-vision-instruct';
        Http::fakeSequence(self::NVIDIA)
            ->push($this->chat("The list shows:\n* 0457 - Amani Otieno - F\n* 0458 - Brian Kiprop - M", $model, in: 6700, out: 200))
            ->push($this->chat($this->answer([$this->learner('0457', 'Amani Otieno'), $this->learner('0458', 'Brian Kiprop', 'M')]), $model, in: 400, out: 150));

        $this->send($this->classWithTeacher())->assertOk();

        $scan = Scan::acrossSchools()->sole();
        $this->assertSame(ScanStatus::Ready, $scan->status);
        $this->assertSame(['0457', '0458'], array_column($scan->result['rows'], 'admission_number'));

        // The follow-up carries the first answer, not the photo; both calls are logged.
        Http::assertSent(fn (Request $request) => count($request->data()['messages'][0]['content']) === 1
            && str_contains($request->data()['messages'][0]['content'][0]['text'], '0457 - Amani Otieno - F'));
        $this->assertSame([['invalid', 6700], ['ok', 400]], AiCall::query()->orderBy('id')->get()->map(fn ($call) => [$call->status, $call->input_tokens])->all());
    }

    public function test_placeholder_notes_are_dropped(): void
    {
        $this->assertSame('', AiClient::note('None'));
        $this->assertSame('', AiClient::note(' N/A '));
        $this->assertSame('', AiClient::note(null));
        $this->assertSame('Page 2 is blurred.', AiClient::note('Page 2 is blurred.'));
    }

    public function test_nvidia_rate_limits_are_tried_again_later(): void
    {
        Http::fake([self::NVIDIA => Http::response(['status' => 429, 'title' => 'Too Many Requests'], 429)]);
        $this->send($this->classWithTeacher())->assertOk();

        $scan = Scan::acrossSchools()->sole();
        $this->assertSame([ScanStatus::Waiting, true], [$scan->status, $scan->hasImages()]);
        $this->assertSame('failed', AiCall::query()->sole()->status);
    }

    // --- Gemini --------------------------------------------------------------------------------

    public function test_gemini_gets_the_schema_all_pages_at_once_and_its_cost_is_logged(): void
    {
        config(['teos.ai.provider' => 'gemini']);
        Http::fake([self::GEMINI => Http::response($this->chat($this->answer([$this->learner('0457', 'Amani Otieno')]), 'gemini-2.5-flash', in: 2000, out: 400))]);

        $this->send($this->classWithTeacher(), photos: 2)->assertOk();

        $this->assertSame(ScanStatus::Ready, Scan::acrossSchools()->sole()->status);
        Http::assertSentCount(1);
        Http::assertSent(function (Request $request) {
            $body = $request->data();

            return $request->hasHeader('Authorization', 'Bearer gemini-test')
                && $body['model'] === 'gemini-2.5-flash'
                && $body['response_format']['type'] === 'json_schema'
                && $body['response_format']['json_schema']['schema']['required'] === ['learners', 'note']
                && count(array_filter($body['messages'][1]['content'], fn ($part) => $part['type'] === 'image_url')) === 2;
        });

        $call = AiCall::query()->sole();
        $this->assertSame(['gemini', 2000, 400], [$call->provider, $call->input_tokens, $call->output_tokens]);
        $this->assertSame((int) round(2000 * 0.30 + 400 * 2.50), $call->cost_micro_usd);
    }

    public function test_each_provider_needs_its_own_key(): void
    {
        Http::fake();
        config(['teos.ai.provider' => 'gemini', 'teos.ai.providers.gemini.api_key' => null]);
        $class = $this->classWithTeacher();

        $this->get(route('scans.create', ['class' => $class->id]))->assertSee(__('scans.errors.not_configured'));
        $this->send($class)->assertStatus(422)->assertJsonValidationErrors(['photos' => __('scans.errors.not_configured')]);

        config(['teos.ai.provider' => 'nvidia']);
        $this->get(route('scans.create', ['class' => $class->id]))->assertDontSee(__('scans.errors.not_configured'));
        Http::assertNothingSent();
    }

    public function test_json_is_found_inside_fences_or_words(): void
    {
        $this->assertSame(['a' => 1], AiClient::parseJson('{"a": 1}'));
        $this->assertSame(['a' => 1], AiClient::parseJson("```json\n{\"a\": 1}\n```"));
        $this->assertSame(['a' => 1], AiClient::parseJson('Sure! {"a": 1} Hope this helps.'));
        $this->assertNull(AiClient::parseJson('[1, 2]'));
        $this->assertNull(AiClient::parseJson('no json here'));
    }

    // --- The real-data safety switch -----------------------------------------------------------

    public function test_test_mode_shows_a_banner_on_every_scan_screen(): void
    {
        Http::fake([self::NVIDIA => Http::response($this->chat($this->answer([$this->learner('1', 'Amani Otieno')]), 'm'))]);
        $class = $this->classWithTeacher();
        $this->send($class)->assertOk();
        $scan = Scan::acrossSchools()->sole();

        foreach ([route('scans.create', ['class' => $class->id]), route('scans.show', $scan), route('scans.index')] as $url) {
            $this->get($url)->assertOk()->assertSee(__('scans.test_mode_banner'));
        }

        config(['teos.ai.real_data_allowed' => true]);
        $this->get(route('scans.index'))->assertOk()->assertDontSee(__('scans.test_mode_banner'));
    }

    public function test_production_refuses_to_scan_until_real_data_is_allowed(): void
    {
        Http::fake([self::NVIDIA => Http::response($this->chat($this->answer([$this->learner('1', 'Amani Otieno')]), 'm'))]);
        $class = $this->classWithTeacher();
        $this->app['env'] = 'production';
        // Laravel checks CSRF tokens outside the testing environment; these requests have none.
        $this->withoutMiddleware(PreventRequestForgery::class);

        $this->get(route('scans.create', ['class' => $class->id]))->assertOk()
            ->assertSee(__('scans.errors.test_mode'))
            ->assertDontSee(__('scans.read_photos'));
        $this->send($class)->assertStatus(422)->assertJsonValidationErrors(['photos' => __('scans.errors.test_mode')]);
        $this->assertSame(0, Scan::acrossSchools()->count());
        Http::assertNothingSent();

        config(['teos.ai.real_data_allowed' => true]);
        $this->send($class)->assertOk();
        $this->assertSame(ScanStatus::Ready, Scan::acrossSchools()->sole()->status);
    }

    public function test_the_usage_command_lists_tokens_per_provider(): void
    {
        Http::fake([self::NVIDIA => Http::response($this->chat($this->answer([$this->learner('1', 'Amani Otieno')]), 'meta/llama-3.2-90b-vision-instruct'))]);
        $this->send($this->classWithTeacher())->assertOk();

        $this->assertSame(0, Artisan::call('teos:ai-usage'));
        $output = Artisan::output();
        $this->assertStringContainsString('meta/llama-3.2-90b-vision-instruct', $output);
        $this->assertStringContainsString('1,200', $output);
    }
}
