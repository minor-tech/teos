<?php

// app/Services/Ai/Drivers/OpenAiCompatibleDriver.php

namespace App\Services\Ai\Drivers;

use App\Services\Ai\AiProvider;
use App\Services\Ai\AiReply;
use App\Services\Ai\AiRequest;
use Illuminate\Support\Facades\Http;

/**
 * The OpenAI-style chat API (POST {base}/chat/completions), which both NVIDIA's endpoints and
 * Google Gemini offer. Photos go as data: URLs. The JSON answer is asked for with a JSON schema
 * when the provider supports it ("schema"), otherwise the schema is written into the instructions
 * ("prompt") and AiClient checks what comes back.
 */
class OpenAiCompatibleDriver implements AiDriver
{
    public function send(AiProvider $provider, AiRequest $request): AiReply
    {
        $images = array_map(fn (array $image) => [
            'type' => 'image_url',
            'image_url' => ['url' => 'data:'.$image['media_type'].';base64,'.$image['data']],
        ], $request->images);

        if ($provider->json === 'schema') {
            $messages = [
                ['role' => 'system', 'content' => $request->system],
                ['role' => 'user', 'content' => [['type' => 'text', 'text' => $request->prompt], ...$images]],
            ];
        } else {
            // Small vision models (NVIDIA's free ones) often ignore a system message next to a photo,
            // echo a JSON schema back, and drift into prose. What works: photo first, then one text
            // with the instructions, ending with an example of the exact JSON shape wanted.
            $text = $request->system."\n\n".$request->prompt
                ."\n\nReply with JSON only, exactly in this shape, with no other words before or after it:\n"
                .json_encode(self::example($request->schema), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            $messages = [['role' => 'user', 'content' => [...$images, ['type' => 'text', 'text' => $text]]]];
        }

        $payload = [
            'model' => $provider->model,
            'messages' => $messages,
            'max_tokens' => (int) config('teos.ai.max_output_tokens'),
            // Copying what is written: no creativity wanted.
            'temperature' => 0.1,
        ];

        if ($provider->json === 'schema') {
            $payload['response_format'] = [
                'type' => 'json_schema',
                'json_schema' => ['name' => 'answer', 'strict' => true, 'schema' => $request->schema],
            ];
        }

        $response = Http::baseUrl($provider->baseUrl)
            ->withToken((string) $provider->apiKey)
            ->acceptJson()
            ->timeout((int) config('teos.ai.timeout_seconds'))
            ->post('/chat/completions', $payload);

        $body = (array) $response->json();
        $choice = (array) data_get($body, 'choices.0', []);
        $finishReason = (string) ($choice['finish_reason'] ?? '');

        return new AiReply(
            status: $response->status(),
            finish: match (true) {
                ! $response->successful() => 'error',
                $finishReason === 'length' => 'length',
                $finishReason === 'content_filter' => 'refused',
                default => 'stop',
            },
            text: $this->text(data_get($choice, 'message.content')),
            model: (string) ($body['model'] ?? $provider->model),
            inputTokens: (int) data_get($body, 'usage.prompt_tokens', 0),
            outputTokens: (int) data_get($body, 'usage.completion_tokens', 0),
            error: $response->successful() ? null : $response->status().' '.(string) (data_get($body, 'error.message') ?? data_get($body, 'detail') ?? data_get($body, 'error.type') ?? data_get($body, '0.error.message') ?? ''),
        );
    }

    /**
     * An example value shaped like a JSON schema: objects with every property, one sample item in
     * lists of objects, empty lists of plain values, the first non-empty choice of an enum.
     */
    public static function example(array $schema): mixed
    {
        return match ($schema['type'] ?? null) {
            'object' => (object) array_map(fn (array $property) => self::example($property), $schema['properties'] ?? []),
            'array' => ($schema['items']['type'] ?? null) === 'object' ? [self::example($schema['items'])] : [],
            'boolean' => false,
            'integer', 'number' => 0,
            default => isset($schema['enum']) ? (string) (array_values(array_filter($schema['enum'], fn ($value) => $value !== ''))[0] ?? '') : '...',
        };
    }

    /**
     * The message text: a string, or a list of parts on some providers.
     */
    private function text(mixed $content): string
    {
        if (is_string($content)) {
            return $content;
        }

        $text = '';
        foreach ((array) $content as $part) {
            if (is_array($part) && ($part['type'] ?? null) === 'text') {
                $text .= (string) ($part['text'] ?? '');
            }
        }

        return $text;
    }
}
