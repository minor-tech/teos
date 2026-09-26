<?php

// app/Support/Assessment/MarkListFile.php

namespace App\Support\Assessment;

use App\Support\Learners\LearnerSheet;

/**
 * A mark list from Excel (.xlsx) or CSV, in the school's own layout: finds the admission number and
 * name columns (as for class lists) and the mark column ("Mark", "Marks", "Score", "Total", or the
 * assessment's name; otherwise the last column that is mostly numbers). The rows then go through
 * the same review as a scanned mark sheet.
 */
final class MarkListFile
{
    private const MARK_HEADERS = ['mark', 'marks', 'score', 'scores', 'total', 'totals', 'points', 'result', 'results'];

    /**
     * @return array{rows: list<array{admission_number: string, name: string, mark: string, unsure: bool}>, error: string|null}
     */
    public static function read(string $path, string $extension, string $assessmentName): array
    {
        $sheet = LearnerSheet::read($path, $extension);

        if ($sheet['error'] !== null) {
            return ['rows' => [], 'error' => $sheet['error']];
        }

        $detected = LearnerSheet::detect($sheet['rows']);
        $mapping = $detected['mapping'];
        $headerLine = $detected['header_line'];

        if ($mapping['admission_number'] === null && $mapping['full_name'] === null && $mapping['first_name'] === null) {
            return ['rows' => [], 'error' => __('assessments.upload.no_learner_columns')];
        }

        $markColumn = self::markColumn($sheet['rows'], $headerLine, $assessmentName, array_filter($mapping, fn ($index) => $index !== null));

        if ($markColumn === null) {
            return ['rows' => [], 'error' => __('assessments.upload.no_mark_column')];
        }

        $rows = [];
        foreach ($sheet['rows'] as $line => $cells) {
            if ($headerLine !== null && $line <= $headerLine) {
                continue;
            }

            $cell = fn (?int $index): string => $index !== null ? trim($cells[$index] ?? '') : '';
            $name = $cell($mapping['full_name']) ?: trim($cell($mapping['first_name']).' '.$cell($mapping['middle_name']).' '.$cell($mapping['last_name']));
            $admission = $cell($mapping['admission_number']);

            if ($admission === '' && $name === '') {
                continue;
            }

            $rows[] = ['admission_number' => $admission, 'name' => $name, 'mark' => $cell($markColumn), 'unsure' => false];
        }

        return ['rows' => $rows, 'error' => $rows === [] ? __('learners.import.empty') : null];
    }

    /**
     * @param  array<int, list<string>>  $rows
     * @param  array<string, int>  $taken  columns already used for learner fields
     */
    private static function markColumn(array $rows, ?int $headerLine, string $assessmentName, array $taken): ?int
    {
        if ($headerLine !== null) {
            foreach ($rows[$headerLine] as $index => $title) {
                $title = mb_strtolower(trim((string) $title));
                if (! in_array($index, $taken, true) && (in_array($title, self::MARK_HEADERS, true) || $title === mb_strtolower(trim($assessmentName)))) {
                    return $index;
                }
            }
        }

        $data = array_filter($rows, fn (int $line) => $headerLine === null || $line > $headerLine, ARRAY_FILTER_USE_KEY);
        $width = max(array_map('count', $data) ?: [0]);

        for ($index = $width - 1; $index >= 0; $index--) {
            if (in_array($index, $taken, true)) {
                continue;
            }

            $values = array_values(array_filter(array_map(fn (array $cells) => trim($cells[$index] ?? ''), $data), fn (string $value) => $value !== ''));
            $numbers = array_filter($values, fn (string $value) => is_numeric(str_replace(',', '.', $value)));

            if ($values !== [] && count($numbers) / count($values) >= 0.7) {
                return $index;
            }
        }

        return null;
    }
}
