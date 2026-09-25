<?php

// app/Services/Ai/Drivers/AnthropicDriver.php

namespace App\Services\Ai\Drivers;

use App\Services\Ai\AiProvider;
use App\Services\Ai\AiReply;
use App\Services\Ai\AiRequest;
use Illuminate\Support\Facades\Http;

/**
 * Anthropic's Messages API (Claude), through Laravel's HTTP client. The answer is constrained to the
 * JSON schema (structured outputs); a safety decline can be re-run on Anthropic's recommended
 * fallback model (server-side fallbacks).
 */
class AnthropicDriver implements AiDriver
{
    private const API_VERSION = '2023-06-01';

    private const FALLBACK_BETA = 'server-side-fallback-2026-07-01';

    public function send(AiProvider $provider, AiRequest $request): AiReply
    {
        $content = [];
        foreach ($request->images as $image) {
            // A PDF mark list goes as a document; photos as images.
            $content[] = ['type' => $image['media_type'] === 'application/pdf' ? 'document' : 'image', 'source' => ['type' => 'base64', 'media_type' => $image['media_type'], 'data' => $image['data']]];
        }
        $content[] = ['type' => 'text', 'text' => $request->prompt];

        $payload = [
            'model' => $provider->model,
            'max_tokens' => (int) config('teos.ai.max_output_tokens'),
            'system' => $request->system,
            'messages' => [['role' => 'user', 'content' => $content]],
            'output_config' => [
                'effort' => (string) config('teos.ai.effort'),
                'format' => ['type' => 'json_schema', 'schema' => $request->schema],
            ],
        ];

        $headers = ['x-api-key' => (string) $provider->apiKey, 'anthropic-version' => self::API_VERSION];

        if ($provider->options['fallbacks'] ?? false) {
            $payload['fallbacks'] = 'default';
            $headers['anthropic-beta'] = self::FALLBACK_BETA;
        }

        $response = Http::baseUrl($provider->baseUrl)
            ->withHeaders($headers)
            ->acceptJson()
            ->timeout((int) config('teos.ai.timeout_seconds'))
            ->post('/v1/messages', $payload);

        $body = (array) $response->json();
        [$input, $output] = $this->tokens($body);
        $stopReason = (string) ($body['stop_reason'] ?? '');

        $text = '';
        foreach ((array) ($body['content'] ?? []) as $block) {
            if (is_array($block) && ($block['type'] ?? null) === 'text') {
                $text .= (string) ($block['text'] ?? '');
            }
        }

        return new AiReply(
            status: $response->status(),
            finish: match (true) {
                ! $response->successful() => 'error',
                $stopReason === 'refusal' => 'refused',
                $stopReason === 'max_tokens' => 'length',
                default => 'stop',
            },
            text: $text,
            model: (string) ($body['model'] ?? $provider->model),
            inputTokens: $input,
            outputTokens: $output,
            error: $response->successful()
                ? ($stopReason === 'refusal' ? (string) data_get($body, 'stop_details.category', 'refusal') : null)
                : $response->status().' '.(string) data_get($body, 'error.type', ''),
        );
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
}
