<?php

// app/Services/Ai/AiClient.php

namespace App\Services\Ai;

use App\Models\AiCall;
use App\Services\Ai\Drivers\AiDriver;
use App\Services\Ai\Drivers\AnthropicDriver;
use App\Services\Ai\Drivers\OpenAiCompatibleDriver;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Log;
use JsonException;

/**
 * The one way TEOS calls AI, whichever provider is set (config('teos.ai.provider')): NVIDIA and
 * Gemini through the OpenAI-style driver, Claude through the Anthropic driver. Everything around
 * the call is the same for all of them: the test-mode and budget checks, reading pages in batches
 * the provider can take, turning the answer into JSON, and logging every call (provider, model,
 * tokens, estimated cost) in ai_calls. Each feature's reader then checks the values.
 */
class AiClient
{
    /**
     * @return array<string, mixed> the parsed JSON answer (joined when the pages needed several calls)
     *
     * @throws AiException
     */
    public function readJson(AiRequest $request): array
    {
        $provider = AiProvider::current();

        // Test mode keeps learner data away from the AI; official documents with no learner data may still be read.
        if ($request->learnerData && AiSpend::blockedHere()) {
            throw new AiException(AiException::TEST_MODE, 'Real learner data is not allowed yet (TEOS_AI_REAL_DATA_ALLOWED=false) and this is production.');
        }

        if (! $provider->configured()) {
            throw new AiException(AiException::NOT_CONFIGURED, "No API key is set for the {$provider->name} provider.");
        }

        if (! AiSpend::withinBudget()) {
            throw new AiException(AiException::OVER_BUDGET, 'The monthly AI budget is used up.');
        }

        // Providers that take one photo per request read the pages one at a time.
        $batches = $request->images === [] ? [[]] : array_chunk($request->images, $provider->imagesPerCall);
        $answers = [];

        foreach ($batches as $images) {
            $answers[] = $this->call($provider, new AiRequest(
                feature: $request->feature,
                userId: $request->userId,
                schoolId: $request->schoolId,
                system: $request->system,
                prompt: $request->prompt,
                schema: $request->schema,
                images: $images,
                learnerData: $request->learnerData,
            ));
        }

        return count($answers) === 1 ? $answers[0] : $this->join($answers);
    }

    /**
     * @return array<string, mixed>
     *
     * @throws AiException
     */
    private function call(AiProvider $provider, AiRequest $request): array
    {
        $started = hrtime(true);

        try {
            $reply = $this->driver($provider)->send($provider, $request);
        } catch (ConnectionException $exception) {
            $this->log($provider, $request, $provider->model, 'failed', 0, 0, $started, 'connection: '.$exception->getMessage());

            throw new AiException(AiException::UNAVAILABLE, 'Connection to the AI failed.', retryable: true);
        }

        if (! $reply->successful()) {
            $this->log($provider, $request, $reply->model, 'failed', $reply->inputTokens, $reply->outputTokens, $started, $reply->error);

            throw new AiException($reply->retryable() ? AiException::UNAVAILABLE : AiException::FAILED, "AI answered {$reply->error}.", $reply->retryable());
        }

        if ($reply->finish === 'refused') {
            $this->log($provider, $request, $reply->model, 'refused', $reply->inputTokens, $reply->outputTokens, $started, $reply->error ?? 'refused');

            throw new AiException(AiException::REFUSED, 'The AI declined to read this.');
        }

        if ($reply->finish === 'length') {
            $this->log($provider, $request, $reply->model, 'invalid', $reply->inputTokens, $reply->outputTokens, $started, 'cut off (max tokens)');

            throw new AiException(AiException::INVALID, 'The answer was cut off.');
        }

        $data = self::parseJson($reply->text);

        // Models asked for JSON only through the instructions sometimes answer in prose instead.
        // One short follow-up (text only, no photo) asks them to turn that answer into the JSON shape.
        if ($data === null && $provider->json === 'prompt' && trim($reply->text) !== '' && $request->images !== []) {
            $this->log($provider, $request, $reply->model, 'invalid', $reply->inputTokens, $reply->outputTokens, $started, 'not json; asking again as json');

            return $this->call($provider, new AiRequest(
                feature: $request->feature,
                userId: $request->userId,
                schoolId: $request->schoolId,
                system: 'You turn a reading of a document into JSON. Copy the values exactly; never add, drop or change anything.',
                prompt: "Here is what was read from the photo:\n\n".mb_substr($reply->text, 0, 20000),
                schema: $request->schema,
                learnerData: $request->learnerData,
            ));
        }

        if ($data === null) {
            $this->log($provider, $request, $reply->model, 'invalid', $reply->inputTokens, $reply->outputTokens, $started, 'not json');

            throw new AiException(AiException::INVALID, 'The answer was not JSON.');
        }

        $this->log($provider, $request, $reply->model, 'ok', $reply->inputTokens, $reply->outputTokens, $started);

        return $data;
    }

    /**
     * The JSON object in an answer: as is, or inside ```json fences or surrounding words (models
     * asked through the instructions sometimes add them).
     *
     * @return array<string, mixed>|null
     */
    public static function parseJson(string $text): ?array
    {
        $candidates = [trim($text)];

        if (preg_match('/```(?:json)?\s*(.*?)```/si', $text, $fenced) === 1) {
            $candidates[] = trim($fenced[1]);
        }

        $first = strpos($text, '{');
        $last = strrpos($text, '}');
        if ($first !== false && $last !== false && $last > $first) {
            $candidates[] = substr($text, $first, $last - $first + 1);
        }

        foreach ($candidates as $candidate) {
            try {
                $data = json_decode($candidate, true, 64, JSON_THROW_ON_ERROR);
            } catch (JsonException) {
                continue;
            }

            if (is_array($data) && ! array_is_list($data)) {
                return $data;
            }
        }

        return null;
    }

    /**
     * A reader's note, or "" when the model wrote a placeholder ("None", "N/A", "null"...).
     */
    public static function note(mixed $note): string
    {
        $note = trim((string) $note);

        return preg_match('/^(none|n\/?a|null|nil|no notes?\.?|-+)$/i', $note) === 1 ? '' : $note;
    }

    /**
     * Joins the answers of several calls (pages read one at a time): lists are put one after the
     * other in page order, texts are joined, anything else keeps the first page's value.
     *
     * @param  list<array<string, mixed>>  $answers
     * @return array<string, mixed>
     */
    private function join(array $answers): array
    {
        $joined = $answers[0];

        foreach (array_slice($answers, 1) as $answer) {
            foreach ($answer as $key => $value) {
                $current = $joined[$key] ?? null;

                if (is_array($current) && array_is_list($current) && is_array($value) && array_is_list($value)) {
                    $joined[$key] = [...$current, ...$value];
                } elseif (is_string($current) && is_string($value)) {
                    $joined[$key] = trim(implode(' ', array_unique(array_filter([trim($current), trim($value)]))));
                } elseif (! array_key_exists($key, $joined)) {
                    $joined[$key] = $value;
                }
            }
        }

        return $joined;
    }

    private function driver(AiProvider $provider): AiDriver
    {
        return app($provider->driver === 'anthropic' ? AnthropicDriver::class : OpenAiCompatibleDriver::class);
    }

    private function log(AiProvider $provider, AiRequest $request, string $model, string $status, int $input, int $output, int|float $started, ?string $error = null): void
    {
        (new AiCall)->forceFill([
            'user_id' => $request->userId,
            'school_id' => $request->schoolId,
            'provider' => $provider->name,
            'feature' => $request->feature,
            'model' => mb_substr($model, 0, 60),
            'status' => $status,
            'input_tokens' => $input,
            'output_tokens' => $output,
            'cost_micro_usd' => $provider->costMicroUsd($model, $input, $output),
            'duration_ms' => (int) ((hrtime(true) - $started) / 1_000_000),
            'error' => $error !== null ? mb_substr($error, 0, 255) : null,
            'created_at' => now(),
        ])->save();

        if ($status !== 'ok') {
            Log::warning('AI call did not succeed', ['provider' => $provider->name, 'feature' => $request->feature, 'status' => $status, 'error' => $error]);
        }
    }
}
