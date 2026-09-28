<?php

// app/Support/Sba/CriterionScore.php

namespace App\Support\Sba;

use App\Enums\Level;
use App\Enums\SbaCriterionMethod;
use Illuminate\Validation\ValidationException;

/**
 * Turns what a teacher entered for one learner on one criterion into the score to store, following the tool:
 *
 *   bands:     ['level' => 'EE', 'marks' => 7]  the mark must sit inside that level's band
 *   checklist: ['checked' => [0, 2, 3]]          the marks of the skills observed are added up
 *   points:    ['points' => 2]                   one of the point values the tool gives
 *   any:       ['not_done' => true]              the learner didn't do it: 0 marks, shown as "not done"
 *
 * A score the tool doesn't allow throws a ValidationException (field "score") and is never saved.
 */
final class CriterionScore
{
    /**
     * @param  array<string, mixed>  $criterion  ToolData criterion
     * @param  array<string, mixed>  $input
     * @return array{marks: int, level: string|null, checked: list<int>|null, not_done: bool}
     */
    public static function resolve(array $criterion, array $input): array
    {
        if (filter_var($input['not_done'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            return ['marks' => 0, 'level' => null, 'checked' => null, 'not_done' => true];
        }

        $max = (int) $criterion['max_marks'];

        return match (SbaCriterionMethod::from($criterion['method'])) {
            SbaCriterionMethod::Bands => self::bands($criterion, $input, $max),
            SbaCriterionMethod::Checklist => self::checklist($criterion, $input, $max),
            SbaCriterionMethod::Points => self::points($criterion, $input),
        };
    }

    /**
     * @param  array<string, mixed>  $criterion
     * @param  array<string, mixed>  $input
     * @return array{marks: int, level: string|null, checked: list<int>|null, not_done: bool}
     */
    private static function bands(array $criterion, array $input, int $max): array
    {
        $level = Level::tryFrom(strtoupper((string) ($input['level'] ?? '')));
        if ($level === null) {
            throw self::invalid(__('sba_tools.score.choose_level'));
        }

        $band = ToolLevels::band($criterion['bands'] ?? null, $level);
        if ($band === null) {
            throw self::invalid(__('sba_tools.score.no_band', ['level' => $level->value]));
        }

        // A level whose band is a single mark ("04 marks") needs no mark chosen.
        $marks = isset($input['marks']) && $input['marks'] !== '' ? $input['marks'] : ($band['min'] === $band['max'] ? $band['max'] : null);
        if (! is_numeric($marks) || (int) $marks != $marks) {
            throw self::invalid(__('sba_tools.score.choose_mark', ['level' => $level->value, 'min' => $band['min'], 'max' => $band['max']]));
        }

        $marks = (int) $marks;
        if ($marks < $band['min'] || $marks > $band['max'] || $marks > $max) {
            throw self::invalid(__('sba_tools.score.outside_band', ['marks' => $marks, 'level' => $level->value, 'min' => $band['min'], 'max' => $band['max']]));
        }

        return ['marks' => $marks, 'level' => $level->value, 'checked' => null, 'not_done' => false];
    }

    /**
     * @param  array<string, mixed>  $criterion
     * @param  array<string, mixed>  $input
     * @return array{marks: int, level: string|null, checked: list<int>|null, not_done: bool}
     */
    private static function checklist(array $criterion, array $input, int $max): array
    {
        $items = $criterion['items'] ?? [];
        $checked = [];

        foreach ((array) ($input['checked'] ?? []) as $position) {
            if (! is_numeric($position) || ! isset($items[(int) $position])) {
                throw self::invalid(__('sba_tools.score.unknown_item'));
            }
            $checked[] = (int) $position;
        }

        $checked = array_values(array_unique($checked));
        sort($checked);
        $marks = min($max, array_sum(array_map(fn (int $position) => (int) $items[$position]['marks'], $checked)));
        $level = ($criterion['bands'] ?? null) ? ToolLevels::level($criterion['bands'], $marks)?->value : null;

        return ['marks' => $marks, 'level' => $level, 'checked' => $checked, 'not_done' => false];
    }

    /**
     * @param  array<string, mixed>  $criterion
     * @param  array<string, mixed>  $input
     * @return array{marks: int, level: string|null, checked: list<int>|null, not_done: bool}
     */
    private static function points(array $criterion, array $input): array
    {
        $allowed = array_map(fn (array $item) => (int) $item['points'], $criterion['items'] ?? []);
        $points = $input['points'] ?? null;

        if (! is_numeric($points) || ! in_array((int) $points, $allowed, true)) {
            throw self::invalid(__('sba_tools.score.choose_points'));
        }

        return ['marks' => (int) $points, 'level' => null, 'checked' => null, 'not_done' => false];
    }

    private static function invalid(string $message): ValidationException
    {
        return ValidationException::withMessages(['score' => $message]);
    }
}
