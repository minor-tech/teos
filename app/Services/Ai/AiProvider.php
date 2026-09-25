<?php

// app/Services/Ai/AiProvider.php

namespace App\Services\Ai;

use InvalidArgumentException;

/**
 * The AI provider in use (config('teos.ai.provider')) and its settings from config/teos.php.
 */
final readonly class AiProvider
{
    /**
     * @param  'openai'|'anthropic'  $driver
     * @param  'schema'|'prompt'  $json
     * @param  array<string, array{input: float, output: float}>  $prices
     * @param  array<string, mixed>  $options  anything driver-specific (Anthropic fallbacks...)
     */
    public function __construct(
        public string $name,
        public string $driver,
        public ?string $apiKey,
        public string $baseUrl,
        public string $model,
        public string $json,
        public int $imagesPerCall,
        public bool $free,
        public array $prices,
        public array $options = [],
    ) {}

    public static function current(): self
    {
        return self::named((string) config('teos.ai.provider'));
    }

    public static function named(string $name): self
    {
        /** @var array<string, mixed>|null $settings */
        $settings = config('teos.ai.providers.'.$name);

        if (! is_array($settings)) {
            throw new InvalidArgumentException("Unknown AI provider [{$name}]. Use nvidia, gemini or anthropic.");
        }

        return new self(
            name: $name,
            driver: (string) $settings['driver'],
            apiKey: trim((string) ($settings['api_key'] ?? '')) ?: null,
            baseUrl: rtrim((string) $settings['base_url'], '/'),
            model: (string) $settings['model'],
            json: (string) ($settings['json'] ?? 'prompt'),
            imagesPerCall: max(1, (int) ($settings['images_per_call'] ?? 1)),
            free: (bool) ($settings['free'] ?? false),
            prices: (array) ($settings['prices'] ?? []),
            options: $settings,
        );
    }

    public function configured(): bool
    {
        return $this->apiKey !== null;
    }

    /**
     * Estimated cost in millionths of a US dollar (prices are dollars per million tokens). Free
     * providers cost 0; a paid model missing from the price list is priced like the dearest one
     * listed, so costs are never under-reported.
     */
    public function costMicroUsd(string $model, int $inputTokens, int $outputTokens): int
    {
        if ($this->free) {
            return 0;
        }

        $price = $this->prices[$model] ?? null;

        if ($price === null) {
            $price = ['input' => 0.0, 'output' => 0.0];
            foreach ($this->prices as $listed) {
                $price = ['input' => max($price['input'], $listed['input']), 'output' => max($price['output'], $listed['output'])];
            }
        }

        return (int) round($inputTokens * $price['input'] + $outputTokens * $price['output']);
    }
}
