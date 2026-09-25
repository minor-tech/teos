<?php

// app/Services/Ai/AiClient.php

namespace App\Services\Ai;

use App\Models\AiCall;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use JsonException;

/**
 * The one way TEOS calls AI: Anthropic's Messages API through Laravel's HTTP client (no SDK).
 * The answer is constrained to a JSON schema (structured outputs) and parsed here; each feature's
 * reader then checks the values. Every call is logged in ai_calls with tokens and cost, whatever
 * the outcome. Model, effort and limits come from config/teos.php.
 */
class AiClient
{
    private const API_VERSION = '2023-06-01';

    private const FALLBACK_BETA = 'server-side-fallback-2026-07-01';

    /**
     * @return array<string, mixed> the parsed JSON answer
     *
     * @throws AiException
     */
    public function readJson(AiRequest $request): array
    {
        if (! AiSpend::configured()) {
            throw new AiException(AiException::NOT_CONFIGURED, 'No AI key is set.');
        }

        if (! AiSpend::withinBudget()) {
            throw new AiException(AiException::OVER_BUDGET, 'The monthly AI budget is used up.');
        }

        $model = (string) config('teos.ai.model');
        $started = hrtime(true);

        try {
            $response = $this->send($model, $request);
        } catch (ConnectionException $exception) {
            $this->log($request, $model, 'failed', 0, 0, $started, 'connection: '.$exception->getMessage());

            throw new AiException(AiException::UNAVAILABLE, 'Connection to the AI failed.', retryable: true);
        }

        $body = (array) $response->json();
        $servedBy = (string) ($body['model'] ?? $model);
        [$input, $output] = $this->tokens($body);

        if (! $response->successful()) {
            $status = $response->status();
            $type = (string) data_get($body, 'error.type', 'http_'.$status);
            $retryable = $status === 429 || $status === 408 || $status >= 500;
            $this->log($request, $servedBy, 'failed', $input, $output, $started, $status.' '.$type);

            throw new AiException($retryable ? AiException::UNAVAILABLE : AiException::FAILED, "AI answered {$status} {$type}.", $retryable);
        }

        $stopReason = (string) ($body['stop_reason'] ?? '');

        if ($stopReason === 'refusal') {
            $this->log($request, $servedBy, 'refused', $input, $output, $started, (string) data_get($body, 'stop_details.category', 'refusal'));

            throw new AiException(AiException::REFUSED, 'The AI declined to read this.');
        }

        if ($stopReason === 'max_tokens') {
            $this->log($request, $servedBy, 'invalid', $input, $output, $started, 'max_tokens');

            throw new AiException(AiException::INVALID, 'The answer was cut off (max_tokens).');
        }

        try {
            $data = json_decode($this->text($body), true, 64, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $data = null;
        }

        if (! is_array($data)) {
            $this->log($request, $servedBy, 'invalid', $input, $output, $started, 'not json');

            throw new AiException(AiException::INVALID, 'The answer was not JSON.');
        }

        $this->log($request, $servedBy, 'ok', $input, $output, $started);

        return $data;
    }

    /**
     * @throws ConnectionException
     */
    private function send(string $model, AiRequest $request): Response
    {
        $content = [];
        foreach ($request->images as $image) {
            $content[] = ['type' => 'image', 'source' => ['type' => 'base64', 'media_type' => $image['media_type'], 'data' => $image['data']]];
        }
        $content[] = ['type' => 'text', 'text' => $request->prompt];

        $payload = [
            'model' => $model,
            'max_tokens' => (int) config('teos.ai.max_output_tokens'),
            'system' => $request->system,
            'messages' => [['role' => 'user', 'content' => $content]],
            'output_config' => [
                'effort' => (string) config('teos.ai.effort'),
                'format' => ['type' => 'json_schema', 'schema' => $request->schema],
            ],
        ];

        $headers = [
            'x-api-key' => (string) config('teos.ai.api_key'),
            'anthropic-version' => self::API_VERSION,
        ];

        if (config('teos.ai.fallbacks')) {
            $payload['fallbacks'] = 'default';
            $headers['anthropic-beta'] = self::FALLBACK_BETA;
        }

        return Http::baseUrl((string) config('teos.ai.base_url'))
            ->withHeaders($headers)
            ->acceptJson()
            ->timeout((int) config('teos.ai.timeout_seconds'))
            ->post('/v1/messages', $payload);
    }

    /**
     * Tokens across every attempt (a declined attempt re-run on the fallback model is listed in
     * usage.iterations; the top-level usage covers only the last one).
     *
     * @param  array<string, mixed>  $body
     * @return array{0: int, 1: int}
     */
    private function tokens(array $body): array
    {
        $iterations = data_get($body, 'usage.iterations');

        if (is_array($iterations) && $iterations !== []) {
            return [
                (int) array_sum(array_map(fn ($entry) => (int) data_get($entry, 'input_tokens', 0), $iterations)),
                (int) array_sum(array_map(fn ($entry) => (int) data_get($entry, 'output_tokens', 0), $iterations)),
            ];
        }

        return [(int) data_get($body, 'usage.input_tokens', 0), (int) data_get($body, 'usage.output_tokens', 0)];
    }

    /**
     * The answer's text blocks (thinking and fallback blocks are skipped).
     *
     * @param  array<string, mixed>  $body
     */
    private function text(array $body): string
    {
        $text = '';

        foreach ((array) ($body['content'] ?? []) as $block) {
            if (is_array($block) && ($block['type'] ?? null) === 'text') {
                $text .= (string) ($block['text'] ?? '');
            }
        }

        return $text;
    }

    private function log(AiRequest $request, string $model, string $status, int $input, int $output, int|float $started, ?string $error = null): void
    {
        (new AiCall)->forceFill([
            'user_id' => $request->userId,
            'school_id' => $request->schoolId,
            'feature' => $request->feature,
            'model' => mb_substr($model, 0, 60),
            'status' => $status,
            'input_tokens' => $input,
            'output_tokens' => $output,
            'cost_micro_usd' => AiSpend::costMicroUsd($model, $input, $output),
            'duration_ms' => (int) ((hrtime(true) - $started) / 1_000_000),
            'error' => $error !== null ? mb_substr($error, 0, 255) : null,
            'created_at' => now(),
        ])->save();

        if ($status !== 'ok') {
            Log::warning('AI call did not succeed', ['feature' => $request->feature, 'status' => $status, 'error' => $error]);
        }
    }
}
