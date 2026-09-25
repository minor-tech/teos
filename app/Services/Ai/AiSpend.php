<?php

// app/Services/Ai/AiSpend.php

namespace App\Services\Ai;

use App\Models\AiCall;

/**
 * Whether AI can be used right now (a key is set, the month's budget isn't used up), and what a
 * call costs from its tokens.
 */
final class AiSpend
{
    public static function configured(): bool
    {
        return trim((string) config('teos.ai.api_key')) !== '';
    }

    public static function monthMicroUsd(): int
    {
        return (int) AiCall::query()->where('created_at', '>=', now()->startOfMonth())->sum('cost_micro_usd');
    }

    public static function withinBudget(): bool
    {
        return self::monthMicroUsd() < (int) round((float) config('teos.ai.monthly_budget_usd') * 1_000_000);
    }

    /**
     * Millionths of a dollar. Prices are dollars per million tokens, so a token costs "price" millionths.
     * An unknown model is priced like the most expensive one listed, so costs are never under-reported.
     */
    public static function costMicroUsd(string $model, int $inputTokens, int $outputTokens): int
    {
        /** @var array<string, array{input: float, output: float}> $prices */
        $prices = config('teos.ai.prices', []);
        $price = $prices[$model] ?? self::mostExpensive($prices);

        return (int) round($inputTokens * $price['input'] + $outputTokens * $price['output']);
    }

    /**
     * @param  array<string, array{input: float, output: float}>  $prices
     * @return array{input: float, output: float}
     */
    private static function mostExpensive(array $prices): array
    {
        $top = ['input' => 0.0, 'output' => 0.0];

        foreach ($prices as $price) {
            $top = ['input' => max($top['input'], $price['input']), 'output' => max($top['output'], $price['output'])];
        }

        return $top;
    }
}
