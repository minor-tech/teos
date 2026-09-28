<?php

// app/Support/Sba/ToolLevels.php

namespace App\Support\Sba;

use App\Enums\Level;

/**
 * Reads a level from a tool's own tables: the overall range table (45–60 EE … 0–14 BE), a part's range table,
 * or a criterion's bands. SBA levels always come from the tool, never from the school's level mapping.
 */
final class ToolLevels
{
    /**
     * The level whose range holds this score, or null if the table doesn't cover it.
     *
     * @param  list<array{level: string, min: int, max: int}>  $ranges
     */
    public static function level(array $ranges, int $score): ?Level
    {
        foreach ($ranges as $range) {
            if ($score >= (int) $range['min'] && $score <= (int) $range['max']) {
                return Level::tryFrom((string) $range['level']);
            }
        }

        return null;
    }

    /**
     * The band for a level, or null.
     *
     * @param  list<array{level: string, min: int, max: int, descriptor?: string|null}>|null  $bands
     * @return array{level: string, min: int, max: int, descriptor?: string|null}|null
     */
    public static function band(?array $bands, Level $level): ?array
    {
        foreach ($bands ?? [] as $band) {
            if ($band['level'] === $level->value) {
                return $band;
            }
        }

        return null;
    }

    /**
     * The marks a teacher can choose within a level's band, highest first ("EE: 8 or 7").
     *
     * @param  list<array{level: string, min: int, max: int}>|null  $bands
     * @return list<int>
     */
    public static function marksFor(?array $bands, Level $level): array
    {
        $band = self::band($bands, $level);

        return $band === null ? [] : range((int) $band['max'], (int) $band['min']);
    }
}
