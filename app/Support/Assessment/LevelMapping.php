<?php

// app/Support/Assessment/LevelMapping.php

namespace App\Support\Assessment;

use App\Enums\Level;
use App\Models\School;

/**
 * How a school turns a percentage into a level, and whether it shows positions.
 * Stored on schools.assessment_settings; without it, the SAMPLE mapping in config('teos.assessment').
 */
final readonly class LevelMapping
{
    /**
     * @param  array<string, int>  $minimums  level code => lowest percentage for it
     */
    public function __construct(public array $minimums, public bool $showPositions, public bool $isSample) {}

    public static function for(?School $school): self
    {
        $saved = $school?->assessment_settings;
        /** @var array<string, int> $sample */
        $sample = config('teos.assessment.levels');

        return new self(
            minimums: array_map('intval', $saved['levels'] ?? $sample),
            showPositions: (bool) ($saved['show_positions'] ?? config('teos.assessment.show_positions')),
            isSample: ! isset($saved['levels']),
        );
    }

    public function levelFor(float $percent): Level
    {
        foreach (Level::cases() as $level) {
            if ($percent >= ($this->minimums[$level->value] ?? 0)) {
                return $level;
            }
        }

        return Level::Below;
    }
}
