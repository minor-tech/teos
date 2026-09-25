<?php

// app/Services/Ai/AiSpend.php

namespace App\Services\Ai;

use App\Models\AiCall;

/**
 * Whether AI can be used right now: the chosen provider has a key, the month's budget isn't used
 * up, and real learner data is allowed (or this isn't production).
 */
final class AiSpend
{
    public static function configured(): bool
    {
        return AiProvider::current()->configured();
    }

    /**
     * Test mode: only sample images may be scanned (TEOS_AI_REAL_DATA_ALLOWED=false).
     */
    public static function testMode(): bool
    {
        return ! (bool) config('teos.ai.real_data_allowed');
    }

    /**
     * In test mode, production refuses to scan at all: real teachers would send real learners.
     */
    public static function blockedHere(): bool
    {
        return self::testMode() && app()->isProduction();
    }

    public static function monthMicroUsd(): int
    {
        return (int) AiCall::query()->where('created_at', '>=', now()->startOfMonth())->sum('cost_micro_usd');
    }

    public static function withinBudget(): bool
    {
        return self::monthMicroUsd() < (int) round((float) config('teos.ai.monthly_budget_usd') * 1_000_000);
    }
}
