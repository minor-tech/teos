<?php

// app/Support/Sba/ToolData.php

namespace App\Support\Sba;

use App\Enums\Level;
use App\Enums\SbaCriterionMethod;
use App\Enums\SbaToolType;

/**
 * One KNEC SBA tool as plain data: what the AI reading returns (after this cleans it), what the review screen
 * edits, what SaveSbaTool stores and what SbaTool::toData() gives back. Cleaning only fixes types and trims
 * text: it never changes a number the document gives, so the checker still sees the document's own mistakes.
 *
 * Shape:
 *   title, learning_area, grades: list<int>, year: int, tool_type: string, completes_by: Y-m-d|null,
 *   total_marks: int, level_scale: int, pages: int|null, guidelines: list<string>,
 *   ranges: list<{level, min, max}>, score_sheet: list<{number, max}>|null,
 *   parts: list<{number, title, marks, ranges|null, instructions: list<string>,
 *     tasks: list<{number, title, marks|null, expectation|null, materials: list<string>,
 *       options: list<{title, steps: list<string>}>, grouping: individual|group, group_min, group_max,
 *       instructions: list<string>,
 *       criteria: list<{number, name, max_marks, method: bands|checklist|points, page|null,
 *         bands: list<{level, min, max, descriptor|null}>|null,
 *         items: checklist list<{number|null, skill|null, descriptor, marks}> or points list<{points, descriptor}>|null}>}>}>
 */
final class ToolData
{
    /**
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>
     */
    public static function clean(array $raw): array
    {
        return [
            'title' => self::text($raw['title'] ?? '', 200),
            'learning_area' => self::text($raw['learning_area'] ?? '', 120),
            'grades' => array_values(array_unique(array_map('intval', array_filter((array) ($raw['grades'] ?? []), 'is_numeric')))),
            'year' => (int) ($raw['year'] ?? 0),
            'tool_type' => (SbaToolType::guess((string) ($raw['tool_type'] ?? '')) ?? SbaToolType::Project)->value,
            'completes_by' => self::date($raw['completes_by'] ?? null),
            'total_marks' => (int) ($raw['total_marks'] ?? 0),
            'level_scale' => (int) ($raw['level_scale'] ?? 4) === 8 ? 8 : 4,
            'pages' => self::intOrNull($raw['pages'] ?? null),
            'guidelines' => self::lines($raw['guidelines'] ?? []),
            'ranges' => self::ranges($raw['ranges'] ?? []),
            'score_sheet' => is_array($raw['score_sheet'] ?? null) ? array_values(array_map(fn ($column) => [
                'number' => (int) ($column['number'] ?? 0),
                'max' => (int) ($column['max'] ?? 0),
            ], array_filter($raw['score_sheet'], 'is_array'))) : null,
            'parts' => array_values(array_map(fn (array $part) => [
                'number' => self::textOrNull($part['number'] ?? null, 10),
                'title' => self::text($part['title'] ?? '', 150),
                'marks' => (int) ($part['marks'] ?? 0),
                'ranges' => ($part['ranges'] ?? null) ? self::ranges($part['ranges']) : null,
                'instructions' => self::lines($part['instructions'] ?? []),
                'tasks' => array_values(array_map(fn (array $task) => self::task($task), array_filter((array) ($part['tasks'] ?? []), 'is_array'))),
            ], array_filter((array) ($raw['parts'] ?? []), 'is_array'))),
        ];
    }

    /**
     * @param  array<string, mixed>  $task
     * @return array<string, mixed>
     */
    private static function task(array $task): array
    {
        $grouping = ($task['grouping'] ?? 'individual') === 'group' ? 'group' : 'individual';

        return [
            'number' => self::textOrNull($task['number'] ?? null, 10),
            'title' => self::text($task['title'] ?? '', 200),
            'marks' => self::intOrNull($task['marks'] ?? null),
            'expectation' => self::textOrNull($task['expectation'] ?? null, 5000),
            'materials' => self::lines($task['materials'] ?? []),
            'options' => array_values(array_map(fn (array $option) => [
                'title' => self::text($option['title'] ?? '', 200),
                'steps' => self::lines($option['steps'] ?? []),
            ], array_filter((array) ($task['options'] ?? []), 'is_array'))),
            'grouping' => $grouping,
            'group_min' => $grouping === 'group' ? self::intOrNull($task['group_min'] ?? null) : null,
            'group_max' => $grouping === 'group' ? self::intOrNull($task['group_max'] ?? null) : null,
            'instructions' => self::lines($task['instructions'] ?? []),
            'criteria' => array_values(array_map(fn (array $criterion) => self::criterion($criterion), array_filter((array) ($task['criteria'] ?? []), 'is_array'))),
        ];
    }

    /**
     * @param  array<string, mixed>  $criterion
     * @return array<string, mixed>
     */
    public static function criterion(array $criterion): array
    {
        $method = SbaCriterionMethod::tryFrom((string) ($criterion['method'] ?? '')) ?? SbaCriterionMethod::Bands;
        $items = array_values(array_filter((array) ($criterion['items'] ?? []), 'is_array'));

        return [
            'number' => (int) ($criterion['number'] ?? 0),
            'name' => self::text($criterion['name'] ?? '', 200),
            'max_marks' => (int) ($criterion['max_marks'] ?? 0),
            'method' => $method->value,
            'page' => self::intOrNull($criterion['page'] ?? null),
            'bands' => ($criterion['bands'] ?? null) ? array_values(array_map(fn (array $band) => [
                'level' => strtoupper(self::text($band['level'] ?? '', 2)),
                'min' => (int) ($band['min'] ?? 0),
                'max' => (int) ($band['max'] ?? 0),
                'descriptor' => self::textOrNull($band['descriptor'] ?? null, 1000),
            ], array_filter((array) $criterion['bands'], 'is_array'))) : null,
            'items' => match ($method) {
                SbaCriterionMethod::Bands => null,
                SbaCriterionMethod::Checklist => array_map(fn (array $item) => [
                    'number' => self::intOrNull($item['number'] ?? null),
                    'skill' => self::textOrNull($item['skill'] ?? null, 200),
                    'descriptor' => self::text($item['descriptor'] ?? '', 1000),
                    'marks' => (int) ($item['marks'] ?? 1),
                ], $items),
                SbaCriterionMethod::Points => array_map(fn (array $item) => [
                    'points' => (int) ($item['points'] ?? 0),
                    'descriptor' => self::text($item['descriptor'] ?? '', 1000),
                ], $items),
            },
        ];
    }

    /**
     * Every criterion of the tool, in tool order, with where it sits ("Part II › Criterion 5").
     *
     * @param  array<string, mixed>  $data
     * @return list<array{criterion: array<string, mixed>, part: array<string, mixed>, task: array<string, mixed>}>
     */
    public static function criteria(array $data): array
    {
        $all = [];
        foreach ($data['parts'] ?? [] as $part) {
            foreach ($part['tasks'] ?? [] as $task) {
                foreach ($task['criteria'] ?? [] as $criterion) {
                    $all[] = ['criterion' => $criterion, 'part' => $part, 'task' => $task];
                }
            }
        }

        return $all;
    }

    /**
     * @return list<array{level: string, min: int, max: int}>
     */
    private static function ranges(mixed $ranges): array
    {
        return array_values(array_map(fn (array $range) => [
            'level' => strtoupper(self::text($range['level'] ?? '', 2)),
            'min' => (int) ($range['min'] ?? 0),
            'max' => (int) ($range['max'] ?? 0),
        ], array_filter((array) $ranges, 'is_array')));
    }

    /**
     * The level codes a tool uses, highest first (the 4-level scale; see LevelScale).
     *
     * @return list<string>
     */
    public static function levelCodes(): array
    {
        return array_map(fn (Level $level) => $level->value, Level::cases());
    }

    /**
     * @return list<string>
     */
    private static function lines(mixed $lines): array
    {
        return array_values(array_filter(array_map(fn ($line) => self::text(is_scalar($line) ? (string) $line : '', 2000), (array) $lines), fn (string $line) => $line !== ''));
    }

    private static function text(mixed $value, int $max): string
    {
        return mb_substr(trim(preg_replace('/\s+/u', ' ', is_scalar($value) ? (string) $value : '') ?? ''), 0, $max);
    }

    private static function textOrNull(mixed $value, int $max): ?string
    {
        $text = self::text($value, $max);

        return $text === '' ? null : $text;
    }

    private static function intOrNull(mixed $value): ?int
    {
        return is_numeric($value) ? (int) $value : null;
    }

    private static function date(mixed $value): ?string
    {
        if (! is_string($value) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return null;
        }

        return checkdate((int) substr($value, 5, 2), (int) substr($value, 8, 2), (int) substr($value, 0, 4)) ? $value : null;
    }
}
