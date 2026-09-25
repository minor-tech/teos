<?php

// app/Support/Learners/LearnerSheet.php

namespace App\Support\Learners;

use App\Support\Curriculum\SimpleXlsx;
use RuntimeException;

/**
 * A class list from Excel (.xlsx) or CSV, in the school's own layout: finds the header row and
 * which column holds what ("Adm No", "Admission Number", "NAME", "Surname", "Other Names", "Sex"...).
 * When it isn't sure, the teacher confirms the columns before the review.
 */
final class LearnerSheet
{
    public const MAX_ROWS = 300;

    /** Fields a column can be mapped to. */
    public const FIELDS = ['admission_number', 'full_name', 'first_name', 'middle_name', 'last_name', 'gender'];

    /** Header words for each field, compared after lower-casing and dropping dots, brackets and extra spaces. */
    private const ALIASES = [
        'admission_number' => [
            'adm', 'adm no', 'admno', 'adm number', 'adm num', 'admn', 'admn no', 'admission', 'admission no',
            'admission number', 'admission num', 'reg no', 'registration no', 'registration number',
        ],
        'full_name' => [
            'name', 'names', 'full name', 'full names', 'learner name', 'learners name', 'learner names',
            'learners names', 'student name', 'students name', 'pupil name', 'pupils name', 'name of learner',
            'name of student', 'learner', 'student', 'pupil',
        ],
        'first_name' => ['first name', 'firstname', 'given name', 'fname', 'first names'],
        'middle_name' => ['middle name', 'middlename', 'other name', 'other names', 'othernames', 'second name'],
        'last_name' => ['last name', 'lastname', 'surname', 'family name', 'lname', 'sur name'],
        'gender' => ['gender', 'sex', 'm/f', 'gender m/f', 'sex m/f', 'boy/girl'],
    ];

    /** How many rows at the top may hold titles before the header. */
    private const HEADER_SEARCH_ROWS = 10;

    /**
     * @return array{rows: array<int, list<string>>, error: string|null} rows keyed by line number
     */
    public static function read(string $path, string $extension): array
    {
        try {
            $lines = strtolower($extension) === 'xlsx' ? SimpleXlsx::read($path) : self::csvLines($path);
        } catch (RuntimeException) {
            return ['rows' => [], 'error' => __('learners.import.unreadable')];
        }

        $rows = [];
        foreach ($lines as $number => $cells) {
            // Excel on Windows may save CSV as Windows-1252, not UTF-8.
            $cells = array_map(fn ($cell) => mb_check_encoding((string) $cell, 'UTF-8') ? (string) $cell : (string) mb_convert_encoding((string) $cell, 'UTF-8', 'Windows-1252'), $cells);
            $cells = array_map(fn ($cell) => trim(str_replace("\u{A0}", ' ', $cell)), $cells);

            if (implode('', $cells) !== '') {
                // Excel saves CSV as UTF-8 with a byte-order mark.
                $cells[0] = (string) preg_replace('/^\x{FEFF}/u', '', $cells[0]);
                $rows[$number] = $cells;
            }
        }

        if ($rows === []) {
            return ['rows' => [], 'error' => __('learners.import.empty')];
        }

        if (count($rows) > self::MAX_ROWS + self::HEADER_SEARCH_ROWS) {
            return ['rows' => [], 'error' => __('learners.import.too_many', ['max' => self::MAX_ROWS])];
        }

        return ['rows' => $rows, 'error' => null];
    }

    /**
     * Finds the header row and guesses each field's column. Confident when the admission number and
     * the names (a full name, or first and last) were found by their headers, each column used once.
     *
     * @param  array<int, list<string>>  $rows
     * @return array{header_line: int|null, mapping: array<string, int|null>, confident: bool}
     */
    public static function detect(array $rows): array
    {
        $best = ['line' => null, 'mapping' => [], 'score' => 0];

        foreach (array_slice($rows, 0, self::HEADER_SEARCH_ROWS, true) as $line => $cells) {
            $mapping = [];

            foreach ($cells as $index => $cell) {
                $field = self::fieldFor($cell);

                if ($field !== null && ! isset($mapping[$field])) {
                    $mapping[$field] = $index;
                }
            }

            if (count($mapping) > $best['score']) {
                $best = ['line' => $line, 'mapping' => $mapping, 'score' => count($mapping)];
            }
        }

        $mapping = array_fill_keys(self::FIELDS, null);

        if ($best['line'] === null) {
            // Titles TEOS doesn't know ("Nambari", "Jina"): a first row of words above rows with numbers.
            $headerLine = self::looksLikeTitles($rows) ? array_key_first($rows) : null;

            return ['header_line' => $headerLine, 'mapping' => self::guessFromContent(self::dataRows($rows, $headerLine), $mapping), 'confident' => false];
        }

        $mapping = [...$mapping, ...$best['mapping']];

        // "Surname" + "Other names": the other names hold the first name.
        if ($mapping['first_name'] === null && $mapping['full_name'] === null && $mapping['middle_name'] !== null && $mapping['last_name'] !== null) {
            [$mapping['first_name'], $mapping['middle_name']] = [$mapping['middle_name'], null];
        }

        $hasNames = $mapping['full_name'] !== null || ($mapping['first_name'] !== null && $mapping['last_name'] !== null);

        return [
            'header_line' => $best['line'],
            'mapping' => $mapping,
            'confident' => $mapping['admission_number'] !== null && $hasNames,
        ];
    }

    /**
     * Column choices for the "which column is which" step: index => "B · Adm No (e.g. 0457)".
     *
     * @param  array<int, list<string>>  $rows
     * @return array<int, string>
     */
    public static function columnOptions(array $rows, ?int $headerLine): array
    {
        $data = self::dataRows($rows, $headerLine);
        $sample = $data === [] ? [] : $data[array_key_first($data)];
        $header = $headerLine !== null ? ($rows[$headerLine] ?? []) : [];
        $count = max(array_map('count', $rows) ?: [0]);
        $options = [];

        for ($index = 0; $index < $count; $index++) {
            $title = trim($header[$index] ?? '');
            $example = trim($sample[$index] ?? '');
            $options[$index] = __('learners.import.column_option', [
                'letter' => self::letter($index),
                'title' => $title !== '' ? $title : __('learners.import.no_title'),
                'example' => $example !== '' ? mb_strimwidth($example, 0, 24, '…') : '—',
            ]);
        }

        return $options;
    }

    /**
     * The data rows as learner rows, using the chosen columns. Blank rows and rows with neither a
     * number nor a name (sub-totals, signatures) are skipped.
     *
     * @param  array<int, list<string>>  $rows
     * @param  array<string, int|null>  $mapping
     * @return list<array{line: int, admission_number: string, full_name: string, first_name: string, middle_name: string, last_name: string, gender: string}>
     */
    public static function learnerRows(array $rows, ?int $headerLine, array $mapping): array
    {
        $cell = fn (array $cells, string $field): string => ($mapping[$field] ?? null) !== null ? trim($cells[$mapping[$field]] ?? '') : '';
        $result = [];

        foreach (self::dataRows($rows, $headerLine) as $line => $cells) {
            $row = ['line' => $line];
            foreach (self::FIELDS as $field) {
                $row[$field] = $cell($cells, $field);
            }
            $row['admission_number'] = LearnerNames::admission($row['admission_number']);

            if ($row['admission_number'] === '' && preg_match('/\p{L}/u', $row['full_name'].$row['first_name'].$row['last_name']) !== 1) {
                continue;
            }

            $result[] = $row;

            if (count($result) >= self::MAX_ROWS) {
                break;
            }
        }

        return $result;
    }

    /**
     * @param  array<int, list<string>>  $rows
     * @return array<int, list<string>>
     */
    private static function dataRows(array $rows, ?int $headerLine): array
    {
        return $headerLine === null ? $rows : array_filter($rows, fn (int $line) => $line > $headerLine, ARRAY_FILTER_USE_KEY);
    }

    /**
     * @param  array<int, list<string>>  $rows
     */
    private static function looksLikeTitles(array $rows): bool
    {
        if (count($rows) < 2) {
            return false;
        }

        $first = $rows[array_key_first($rows)];

        if (array_filter($first, fn (string $cell) => preg_match('/\d/', $cell) === 1) !== []) {
            return false;
        }

        $second = array_values(array_slice($rows, 1, 1))[0];

        return array_filter($second, fn (string $cell) => preg_match('/\d/', $cell) === 1) !== [];
    }

    private static function fieldFor(string $header): ?string
    {
        $key = trim((string) preg_replace(['/[.\'’():_\-]/u', '/\s+/u'], ['', ' '], mb_strtolower($header)));

        foreach (self::ALIASES as $field => $aliases) {
            if (in_array($key, $aliases, true)) {
                return $field;
            }
        }

        return null;
    }

    /**
     * No header row: guess from the values (a column of short codes with digits, a column of names,
     * a column of M/F). Always shown to the teacher to confirm.
     *
     * @param  array<int, list<string>>  $rows
     * @param  array<string, int|null>  $mapping
     * @return array<string, int|null>
     */
    private static function guessFromContent(array $rows, array $mapping): array
    {
        $sample = array_slice($rows, 0, 20);
        $count = max(array_map('count', $sample) ?: [0]);

        for ($index = 0; $index < $count; $index++) {
            $values = array_values(array_filter(array_map(fn (array $cells) => $cells[$index] ?? '', $sample), fn (string $value) => $value !== ''));

            if ($values === []) {
                continue;
            }

            $share = fn (callable $test): float => count(array_filter($values, $test)) / count($values);

            if ($mapping['gender'] === null && $share(fn (string $value) => LearnerNames::gender($value) !== null) >= 0.8) {
                $mapping['gender'] = $index;
            } elseif ($mapping['admission_number'] === null && $share(fn (string $value) => preg_match('/\d/', $value) === 1 && mb_strlen($value) <= 15) >= 0.8
                && $share(fn (string $value) => ctype_digit($value) && (int) $value <= 100) < 0.8) {
                $mapping['admission_number'] = $index;
            } elseif ($mapping['full_name'] === null && $share(fn (string $value) => preg_match('/^\p{L}[\p{L}\s\'\-.]+$/u', $value) === 1 && str_contains($value, ' ')) >= 0.8) {
                $mapping['full_name'] = $index;
            }
        }

        return $mapping;
    }

    private static function letter(int $index): string
    {
        $letters = '';
        for ($index++; $index > 0; $index = intdiv($index - 1, 26)) {
            $letters = chr(65 + ($index - 1) % 26).$letters;
        }

        return $letters;
    }

    /**
     * @return array<int, list<string>>
     */
    private static function csvLines(string $path): array
    {
        $handle = @fopen($path, 'r');

        if ($handle === false) {
            throw new RuntimeException('unreadable');
        }

        $lines = [];
        $number = 0;

        try {
            // A CSV saved by Excel in some regions uses ";" between cells.
            $first = (string) fgets($handle);
            $separator = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
            rewind($handle);

            while (($cells = fgetcsv($handle, separator: $separator, escape: '')) !== false) {
                $lines[++$number] = array_map(fn ($cell) => (string) $cell, $cells);

                if ($number > self::MAX_ROWS + self::HEADER_SEARCH_ROWS + 50) {
                    break;
                }
            }
        } finally {
            fclose($handle);
        }

        return $lines;
    }
}
