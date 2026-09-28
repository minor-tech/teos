<?php

// app/Support/Sba/ToolChecker.php

namespace App\Support\Sba;

use App\Enums\SbaCriterionMethod;

/**
 * Checks an SBA tool (as ToolData) for the mistakes a reading can make, or the document itself contains: marks
 * that don't add up, bands with gaps or overlaps, range tables that don't cover every score, repeated numbers,
 * a score sheet that disagrees with the criteria. It only reports; it never corrects. The super admin decides.
 */
final class ToolChecker
{
    /**
     * @param  array<string, mixed>  $data  ToolData
     * @return list<array{code: string, message: string, where: string}>
     */
    public static function check(array $data): array
    {
        $warnings = [];
        $add = function (string $code, string $where, array $params = []) use (&$warnings): void {
            $warnings[] = ['code' => $code, 'message' => __('sba_tools.checks.'.$code, $params), 'where' => $where];
        };

        $tool = __('sba_tools.where.tool');
        $total = (int) ($data['total_marks'] ?? 0);
        $parts = $data['parts'] ?? [];

        if ($parts === []) {
            $add('no_parts', $tool);
        }

        // Parts add up to the tool's total.
        $partsSum = array_sum(array_map(fn (array $part) => (int) $part['marks'], $parts));
        if ($parts !== [] && $partsSum !== $total) {
            $add('parts_sum', $tool, ['sum' => $partsSum, 'total' => $total]);
        }

        self::checkRanges($data['ranges'] ?? [], $total, $tool, $add, required: true);

        foreach ($parts as $part) {
            $partWhere = self::partName($part);
            $tasks = $part['tasks'] ?? [];

            // A part's marks: its tasks' marks (or their criteria where a task gives none).
            $tasksSum = array_sum(array_map(fn (array $task) => $task['marks'] ?? self::criteriaSum($task), $tasks));
            if ($tasks !== [] && $tasksSum !== (int) $part['marks']) {
                $add('part_sum', $partWhere, ['sum' => $tasksSum, 'marks' => $part['marks']]);
            }

            if ($part['ranges'] ?? null) {
                self::checkRanges($part['ranges'], (int) $part['marks'], $partWhere, $add, required: true);
            }

            foreach ($tasks as $task) {
                $taskWhere = $partWhere.' › '.self::taskName($task);
                $criteriaSum = self::criteriaSum($task);

                if (($task['criteria'] ?? []) === []) {
                    $add('task_no_criteria', $taskWhere);
                } elseif ($task['marks'] !== null && $criteriaSum !== (int) $task['marks']) {
                    $add('task_sum', $taskWhere, ['sum' => $criteriaSum, 'marks' => $task['marks']]);
                }

                if ($task['grouping'] === 'group' && $task['group_min'] !== null && $task['group_max'] !== null && $task['group_min'] > $task['group_max']) {
                    $add('group_size', $taskWhere, ['min' => $task['group_min'], 'max' => $task['group_max']]);
                }

                foreach ($task['criteria'] ?? [] as $criterion) {
                    self::checkCriterion($criterion, $partWhere.' › '.__('sba_tools.where.criterion', ['number' => $criterion['number']]), $add);
                }
            }
        }

        // Criteria are numbered 1, 2, 3… straight through the tool, like the score sheet's columns.
        $numbers = array_map(fn (array $entry) => (int) $entry['criterion']['number'], ToolData::criteria($data));
        foreach (array_keys(array_filter(array_count_values($numbers), fn (int $count) => $count > 1)) as $number) {
            $add('criterion_number_repeated', $tool, ['number' => $number]);
        }
        $expected = $numbers === [] ? [] : range(1, count($numbers));
        $missing = array_diff($expected, $numbers);
        if ($missing !== []) {
            $add('criterion_numbers_gap', $tool, ['numbers' => implode(', ', $missing)]);
        }

        self::checkScoreSheet($data, $add);

        return $warnings;
    }

    /**
     * @param  array<string, mixed>  $criterion
     */
    private static function checkCriterion(array $criterion, string $where, callable $add): void
    {
        $max = (int) $criterion['max_marks'];
        $items = $criterion['items'] ?? [];

        if ($max <= 0) {
            $add('criterion_max', $where);

            return;
        }

        switch (SbaCriterionMethod::from($criterion['method'])) {
            case SbaCriterionMethod::Bands:
                if (($criterion['bands'] ?? []) === []) {
                    $add('bands_missing', $where);
                } else {
                    self::checkBands($criterion['bands'], $max, $where, $add);
                }
                foreach ($criterion['bands'] ?? [] as $band) {
                    if (($band['descriptor'] ?? null) === null) {
                        $add('band_descriptor_missing', $where, ['level' => $band['level']]);
                    }
                }
                break;

            case SbaCriterionMethod::Checklist:
                $sum = array_sum(array_map(fn (array $item) => (int) $item['marks'], $items));
                if ($items === []) {
                    $add('checklist_empty', $where);
                } elseif ($sum !== $max) {
                    $add('checklist_sum', $where, ['sum' => $sum, 'max' => $max]);
                }
                $itemNumbers = array_filter(array_map(fn (array $item) => $item['number'] ?? null, $items), fn ($number) => $number !== null);
                foreach (array_keys(array_filter(array_count_values($itemNumbers), fn (int $count) => $count > 1)) as $number) {
                    $add('item_number_repeated', $where, ['number' => $number]);
                }
                if ($criterion['bands'] ?? null) {
                    self::checkBands($criterion['bands'], $max, $where, $add);
                }
                break;

            case SbaCriterionMethod::Points:
                $points = array_map(fn (array $item) => (int) $item['points'], $items);
                if ($items === []) {
                    $add('points_empty', $where);
                } elseif (max($points) !== $max) {
                    $add('points_max', $where, ['highest' => max($points), 'max' => $max]);
                }
                if (count($points) !== count(array_unique($points))) {
                    $add('points_repeated', $where);
                }
                break;
        }
    }

    /**
     * A criterion's level bands: every level once, highest band ending at the criterion's maximum, each band
     * starting just above the next one down (no gaps, no overlaps). The lowest band may start at 0 or more.
     *
     * @param  list<array{level: string, min: int, max: int}>  $bands
     */
    private static function checkBands(array $bands, int $max, string $where, callable $add): void
    {
        self::checkLevelsContiguous($bands, $max, $where, $add, lowestFromZero: false);
    }

    /**
     * A range table (overall or per part): like bands, and it must also start at 0 so every total has a level.
     *
     * @param  list<array{level: string, min: int, max: int}>  $ranges
     */
    private static function checkRanges(array $ranges, int $total, string $where, callable $add, bool $required): void
    {
        if ($ranges === []) {
            if ($required) {
                $add('ranges_missing', $where);
            }

            return;
        }

        self::checkLevelsContiguous($ranges, $total, $where, $add, lowestFromZero: true, prefix: 'ranges_');
    }

    /**
     * @param  list<array{level: string, min: int, max: int}>  $bands
     */
    private static function checkLevelsContiguous(array $bands, int $max, string $where, callable $add, bool $lowestFromZero, string $prefix = 'bands_'): void
    {
        $codes = ToolData::levelCodes();
        $byLevel = [];

        foreach ($bands as $band) {
            if (! in_array($band['level'], $codes, true)) {
                $add($prefix.'unknown_level', $where, ['level' => $band['level']]);

                continue;
            }
            if (isset($byLevel[$band['level']])) {
                $add($prefix.'level_repeated', $where, ['level' => $band['level']]);

                continue;
            }
            if ($band['min'] > $band['max']) {
                $add($prefix.'reversed', $where, ['level' => $band['level'], 'min' => $band['min'], 'max' => $band['max']]);
            }
            $byLevel[$band['level']] = $band;
        }

        $missing = array_diff($codes, array_keys($byLevel));
        if ($missing !== []) {
            $add($prefix.'level_missing', $where, ['levels' => implode(', ', $missing)]);

            return;
        }

        $ordered = array_map(fn (string $code) => $byLevel[$code], $codes);

        if ($ordered[0]['max'] !== $max) {
            $add($prefix.'top', $where, ['level' => $ordered[0]['level'], 'top' => $ordered[0]['max'], 'max' => $max]);
        }

        for ($index = 1; $index < count($ordered); $index++) {
            $upper = $ordered[$index - 1];
            $lower = $ordered[$index];

            if ($lower['max'] >= $upper['min']) {
                $add($prefix.'overlap', $where, ['upper' => $upper['level'], 'lower' => $lower['level']]);
            } elseif ($lower['max'] !== $upper['min'] - 1) {
                $add($prefix.'gap', $where, ['upper' => $upper['level'], 'lower' => $lower['level'], 'from' => $lower['max'] + 1, 'to' => $upper['min'] - 1]);
            }
        }

        $lowest = $ordered[count($ordered) - 1];
        if ($lowestFromZero && $lowest['min'] !== 0) {
            $add($prefix.'bottom', $where, ['level' => $lowest['level'], 'min' => $lowest['min']]);
        }
    }

    /**
     * The score sheet's columns: one per criterion, the same maximum, adding up to the total.
     *
     * @param  array<string, mixed>  $data
     */
    private static function checkScoreSheet(array $data, callable $add): void
    {
        $columns = $data['score_sheet'] ?? null;
        if ($columns === null) {
            return;
        }

        $where = __('sba_tools.where.score_sheet');
        $criteria = [];
        foreach (ToolData::criteria($data) as $entry) {
            $criteria[(int) $entry['criterion']['number']] = (int) $entry['criterion']['max_marks'];
        }

        foreach ($columns as $column) {
            if (! isset($criteria[$column['number']])) {
                $add('sheet_unknown_column', $where, ['number' => $column['number']]);
            } elseif ($criteria[$column['number']] !== $column['max']) {
                $add('sheet_max', $where, ['number' => $column['number'], 'sheet' => $column['max'], 'max' => $criteria[$column['number']]]);
            }
        }

        $missing = array_diff(array_keys($criteria), array_map(fn (array $column) => $column['number'], $columns));
        if ($missing !== []) {
            $add('sheet_missing_columns', $where, ['numbers' => implode(', ', $missing)]);
        }

        $sum = array_sum(array_map(fn (array $column) => $column['max'], $columns));
        if ($sum !== (int) $data['total_marks']) {
            $add('sheet_sum', $where, ['sum' => $sum, 'total' => $data['total_marks']]);
        }
    }

    /**
     * @param  array<string, mixed>  $task
     */
    private static function criteriaSum(array $task): int
    {
        return array_sum(array_map(fn (array $criterion) => (int) $criterion['max_marks'], $task['criteria'] ?? []));
    }

    /**
     * @param  array<string, mixed>  $part
     */
    private static function partName(array $part): string
    {
        return $part['number'] ? __('sba_tools.where.part', ['number' => $part['number'], 'title' => $part['title']]) : $part['title'];
    }

    /**
     * @param  array<string, mixed>  $task
     */
    private static function taskName(array $task): string
    {
        return $task['number'] ? __('sba_tools.where.task', ['number' => $task['number']]) : $task['title'];
    }
}
