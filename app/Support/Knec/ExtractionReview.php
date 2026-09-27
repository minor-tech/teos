<?php

// app/Support/Knec/ExtractionReview.php

namespace App\Support\Knec;

use App\Actions\Knec\ManageScheduleEntries;
use App\Enums\Grade;
use App\Enums\SbaToolType;
use App\Models\KnecExtraction;
use App\Models\SbaScheduleEntry;
use App\Services\Ai\Readers\SbaScheduleReader;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * The review of an extraction on the shared review grid: one row per schedule row the AI read, the
 * reader's doubts highlighted, values that can't be saved marked, rows already saved from this document
 * skipped. The same checks run again on the rows the super admin sends back (SaveExtraction).
 */
final class ExtractionReview
{
    public const KEYS = ['section', 'level', 'grades', 'tool_type', 'learning_areas', 'variants', 'opens_on', 'upload_by', 'page'];

    /**
     * @return list<array{label: string, key: string, type?: string, options?: array<string, string>, span: int, wide: int, maxlength?: int, inputmode?: string, placeholder?: string}>
     */
    public static function columns(): array
    {
        $label = fn (string $key) => __('knec.extract.columns.'.$key);

        return [
            ['key' => 'section', 'label' => $label('section'), 'span' => 2, 'wide' => 1, 'maxlength' => 10],
            ['key' => 'level', 'label' => $label('level'), 'span' => 4, 'wide' => 3, 'maxlength' => 120],
            ['key' => 'grades', 'label' => $label('grades'), 'span' => 3, 'wide' => 2, 'maxlength' => 40],
            ['key' => 'tool_type', 'label' => $label('tool_type'), 'type' => 'select', 'options' => SbaToolType::options(), 'placeholder' => '—', 'span' => 3, 'wide' => 3],
            ['key' => 'page', 'label' => $label('page'), 'span' => 2, 'wide' => 1, 'maxlength' => 3, 'inputmode' => 'numeric'],
            ['key' => 'learning_areas', 'label' => $label('learning_areas'), 'span' => 6, 'wide' => 6, 'maxlength' => 2000],
            ['key' => 'variants', 'label' => $label('variants'), 'span' => 6, 'wide' => 6, 'maxlength' => 2000],
            ['key' => 'opens_on', 'label' => $label('opens_on'), 'span' => 3, 'wide' => 3, 'maxlength' => 10],
            ['key' => 'upload_by', 'label' => $label('upload_by'), 'span' => 3, 'wide' => 3, 'maxlength' => 10],
        ];
    }

    /**
     * @return list<array{cells: array<string, string>, doubtful: list<string>, problems: array<string, string>, skip: string|null, line: int|null}>
     */
    public static function rows(KnecExtraction $extraction): array
    {
        $existing = SbaScheduleEntry::query()->where('knec_document_id', $extraction->knec_document_id)->get();
        $rows = [];

        foreach ($extraction->result['rows'] ?? [] as $read) {
            $cells = [
                'section' => (string) ($read['section'] ?? ''),
                'level' => (string) ($read['level'] ?? ''),
                'grades' => (string) ($read['grades'] ?? ''),
                'tool_type' => (string) ($read['tool_type'] ?? ''),
                'learning_areas' => implode('; ', (array) ($read['learning_areas'] ?? [])),
                'variants' => implode('; ', (array) ($read['variants'] ?? [])),
                'opens_on' => (string) ($read['opens_on'] ?? ''),
                'upload_by' => (string) ($read['upload_by'] ?? ''),
                'page' => (string) ($read['page'] ?? ''),
            ];

            $checked = self::check($cells);
            $duplicate = $checked['entry'] !== null && $existing->contains(fn (SbaScheduleEntry $entry) => self::same($entry, $checked['entry']));

            $rows[] = [
                'cells' => $cells,
                'doubtful' => array_values(array_unique([
                    ...(($read['unsure'] ?? false) ? ['level', 'grades', 'learning_areas', 'opens_on', 'upload_by'] : []),
                    ...self::looksWrong($read, $extraction->document?->pages),
                ])),
                'problems' => $checked['problems'],
                'skip' => $duplicate ? __('knec.extract.duplicate') : null,
                'line' => ($read['page'] ?? null) !== null ? (int) $read['page'] : null,
            ];
        }

        return $rows;
    }

    /**
     * Checks one row's cells. Returns the problems (cell => message) and, when there are none, the values of
     * the schedule entry it would make.
     *
     * @param  array<string, mixed>  $cells
     * @return array{problems: array<string, string>, entry: array<string, mixed>|null}
     */
    public static function check(array $cells): array
    {
        $problems = [];
        $level = trim((string) ($cells['level'] ?? ''));
        $grades = self::grades(SbaScheduleReader::gradeText((string) ($cells['grades'] ?? '')));
        $tool = SbaToolType::tryFrom((string) ($cells['tool_type'] ?? ''));
        $opens = self::date((string) ($cells['opens_on'] ?? ''));
        $upload = self::date((string) ($cells['upload_by'] ?? ''));
        $page = trim((string) ($cells['page'] ?? ''));

        if ($level === '' && $grades === []) {
            $problems['level'] = __('knec.extract.needs_something');
        }
        if ($grades === null) {
            $problems['grades'] = __('knec.extract.bad_grade');
        }
        if ($tool === null) {
            $problems['tool_type'] = __('knec.extract.bad_tool');
        }
        if ($opens === null) {
            $problems['opens_on'] = __('knec.extract.bad_date');
        }
        if ($upload === null) {
            $problems['upload_by'] = __('knec.extract.bad_date');
        }
        if ($opens !== null && $upload !== null && $upload->lt($opens)) {
            $problems['upload_by'] = __('knec.extract.dates_order');
        }
        if ($page !== '' && (! ctype_digit($page) || (int) $page < 1 || (int) $page > 999)) {
            $problems['page'] = __('knec.extract.bad_page');
        }

        if ($problems !== []) {
            return ['problems' => $problems, 'entry' => null];
        }

        return ['problems' => [], 'entry' => [
            'section' => mb_substr(trim((string) ($cells['section'] ?? '')), 0, 10) ?: null,
            'level_label' => mb_substr($level !== '' ? $level : implode(', ', array_map(fn (int $grade) => Grade::from($grade)->label(), $grades)), 0, 120),
            'grades' => $grades,
            'tool_type' => $tool->value,
            'learning_areas' => ManageScheduleEntries::lines((string) ($cells['learning_areas'] ?? '')),
            'learner_variants' => ManageScheduleEntries::lines((string) ($cells['variants'] ?? '')) ?: null,
            'opens_on' => $opens->toDateString(),
            'upload_by' => $upload->toDateString(),
            'page' => $page !== '' ? (int) $page : null,
        ]];
    }

    /**
     * Cells TEOS highlights even when the reader was sure (small models often are, wrongly): learner groups
     * read as learning areas, a tool type that doesn't fit the learning areas, a page beyond the document.
     *
     * @param  array<string, mixed>  $read
     * @return list<string>
     */
    private static function looksWrong(array $read, ?int $pages): array
    {
        $areas = (array) ($read['learning_areas'] ?? []);
        $doubts = [];

        if (collect($areas)->contains(fn ($area) => preg_match('/impair|disabilit|regular learners|(foundation|intermediate) level/i', (string) $area) === 1)) {
            $doubts[] = 'learning_areas';
        }

        $integrated = ($read['tool_type'] ?? '') === SbaToolType::Integrated->value;
        if ($integrated === ($areas !== [])) {
            $doubts[] = 'tool_type';
        }

        if ($pages !== null && is_numeric($read['page'] ?? null) && (int) $read['page'] > $pages) {
            $doubts[] = 'page';
        }

        return $doubts;
    }

    /**
     * An entry saved from this document already says the same (grades, tool, areas and dates).
     *
     * @param  array<string, mixed>  $values
     */
    public static function same(SbaScheduleEntry $entry, array $values): bool
    {
        $sorted = function (array $list): array {
            $list = array_map(fn ($item) => mb_strtolower((string) $item), $list);
            sort($list);

            return $list;
        };

        return $entry->opens_on->toDateString() === $values['opens_on']
            && $entry->upload_by->toDateString() === $values['upload_by']
            && $entry->tool_type->value === $values['tool_type']
            && $sorted($entry->grades) === $sorted($values['grades'])
            && $sorted($entry->learning_areas) === $sorted($values['learning_areas']);
    }

    /**
     * "4, 5" / "PP1" / "" -> grade numbers; null when a part isn't a grade.
     *
     * @return list<int>|null
     */
    private static function grades(string $text): ?array
    {
        $grades = [];

        foreach (preg_split('/\s*,\s*/', trim($text)) ?: [] as $part) {
            if ($part === '') {
                continue;
            }

            $grade = Grade::parse($part);
            if ($grade === null) {
                return null;
            }
            $grades[] = $grade->value;
        }

        return array_values(array_unique($grades));
    }

    private static function date(string $text): ?Carbon
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($text)) !== 1) {
            return null;
        }

        try {
            $date = Carbon::createFromFormat('Y-m-d', trim($text));
        } catch (Throwable) {
            return null;
        }

        return $date !== null && $date->toDateString() === trim($text) ? $date->startOfDay() : null;
    }
}
