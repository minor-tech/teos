<?php

// app/Models/AiCall.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One AI call, logged by App\Services\Ai\AiClient: teacher, school, feature, tokens and cost.
 * A platform log (like the audit log), so not filtered by school; written once, never changed.
 *
 * @property int $id
 * @property int|null $user_id
 * @property int|null $school_id
 * @property string|null $provider nvidia | gemini | anthropic
 * @property string $feature
 * @property string $model
 * @property string $status ok | failed | refused | invalid
 * @property int $input_tokens
 * @property int $output_tokens
 * @property int $cost_micro_usd
 * @property int $duration_ms
 * @property string|null $error
 * @property Carbon $created_at
 */
class AiCall extends Model
{
    public const UPDATED_AT = null;

    /** @var list<string> */
    protected $fillable = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'input_tokens' => 'integer',
            'output_tokens' => 'integer',
            'cost_micro_usd' => 'integer',
            'duration_ms' => 'integer',
        ];
    }

    public function costUsd(): float
    {
        return $this->cost_micro_usd / 1_000_000;
    }
}
