<?php

// app/Support/Curriculum/CurriculumSheet.php

namespace App\Support\Curriculum;

use App\Enums\Grade;
use RuntimeException;

/**
 * The curriculum template (grade, learning_area, strand_number, strand, sub_strand_number, sub_strand):
 * reading it from .csv or .xlsx and checking every row. Used by teacher uploads and by the super
 * admin's teos:import-curriculum, so both accept exactly the same files.
 */
final class CurriculumSheet
{
    public const COLUMNS = ['grade', 'learning_area', 'strand_number', 'strand', 'sub_strand_number', 'sub_strand'];

    public const MAX_ROWS = 3000;

    private const NUMBER = '/^\d{1,3}(\.\d{1,3})?$/';

    /**
     * Rows keyed by their line (row) number in the file, header removed, blank lines skipped.
     *
     * @return array{rows: array<int, array<string, string>>, error: string|null}
     */
    public static function read(string $path, string $extension): array
    {
        if (! is_file($path)) {
            return ['rows' => [], 'error' => __('curriculum.import.no_file', ['path' => $path])];
        }

        try {
            $lines = strtolower($extension) === 'xlsx' ? SimpleXlsx::read($path) : self::csvLines($path);
        } catch (RuntimeException) {
            return ['rows' => [], 'error' => __('curriculum.upload.unreadable')];
        }

        // Not array_shift(): it would renumber the lines.
        $headerLine = array_key_first($lines);
        $header = $headerLine === null ? [] : $lines[$headerLine];
        unset($lines[$headerLine]);
        $header = array_map(fn ($cell) => mb_strtolower(trim((string) $cell)), $header);
        // Excel saves CSV as UTF-8 with a byte-order mark.
        $header[0] = preg_replace('/^\x{FEFF}/u', '', $header[0] ?? '');

        if (array_slice(array_pad($header, 6, ''), 0, 6) !== self::COLUMNS || count(array_filter(array_slice($header, 6))) > 0) {
            return ['rows' => [], 'error' => __('curriculum.import.bad_header', ['columns' => implode(',', self::COLUMNS)])];
        }

        $rows = [];

        foreach ($lines as $line => $cells) {
            $cells = array_map(fn ($cell) => trim((string) $cell), $cells);

            if (implode('', $cells) === '') {
                continue;
            }

            $rows[$line] = array_combine(self::COLUMNS, array_pad(array_slice($cells, 0, 6), 6, ''));
        }

        if ($rows === []) {
            return ['rows' => [], 'error' => __('curriculum.import.empty')];
        }

        if (count($rows) > self::MAX_ROWS) {
            return ['rows' => [], 'error' => __('curriculum.upload.too_many', ['max' => self::MAX_ROWS])];
        }

        return ['rows' => $rows, 'error' => null];
    }

    /**
     * Splits rows into good ones and bad ones (with the reasons). A strand number without a dot
     * ("1", as Excel shows 1.0 typed into a number column) is read as "1.0".
     *
     * @param  array<int, array<string, string>>  $rows
     * @return array{valid: array<int, array<string, string>>, invalid: array<int, array{cells: array<string, string>, problems: list<string>}>}
     */
    public static function check(array $rows): array
    {
        $valid = [];
        $invalid = [];
        $seen = ['s' => [], 'ss' => []];

        foreach ($rows as $line => $row) {
            if (preg_match('/^\d{1,3}$/', $row['strand_number']) === 1) {
                $row['strand_number'] .= '.0';
            }

            // "PP1", "Grade 7" and "7" all mean a grade; the rest of the import uses its number.
            $parsedGrade = Grade::parse($row['grade']);
            if ($parsedGrade !== null) {
                $row['grade'] = (string) $parsedGrade->value;
            }

            $problems = self::problems($row);

            // The same number must always have the same name within the file.
            $strandKey = $row['grade'].'|'.mb_strtolower($row['learning_area']).'|'.$row['strand_number'];
            $subKey = $strandKey.'|'.$row['sub_strand_number'];

            if ($problems === [] && isset($seen['s'][$strandKey]) && $seen['s'][$strandKey] !== $row['strand']) {
                $problems[] = __('curriculum.import.strand_conflict', ['number' => $row['strand_number']]);
            }

            if ($problems === [] && $row['sub_strand_number'] !== '' && isset($seen['ss'][$subKey]) && $seen['ss'][$subKey] !== $row['sub_strand']) {
                $problems[] = __('curriculum.import.sub_strand_conflict', ['number' => $row['sub_strand_number']]);
            }

            if ($problems !== []) {
                $invalid[$line] = ['cells' => $row, 'problems' => $problems];

                continue;
            }

            $seen['s'][$strandKey] = $row['strand'];
            if ($row['sub_strand_number'] !== '') {
                $seen['ss'][$subKey] = $row['sub_strand'];
            }
            $valid[$line] = $row;
        }

        return ['valid' => $valid, 'invalid' => $invalid];
    }

    /**
     * @param  array<string, string>  $row
     * @return list<string>
     */
    private static function problems(array $row): array
    {
        $problems = [];

        if (preg_match('/^-?\d$/', $row['grade']) !== 1 || Grade::tryFrom((int) $row['grade']) === null) {
            $problems[] = __('curriculum.import.bad_grade');
        }

        foreach (['learning_area' => 100, 'strand' => 150, 'sub_strand' => 150] as $column => $max) {
            if (mb_strlen($row[$column]) > $max) {
                $problems[] = __('curriculum.import.too_long', ['column' => $column, 'max' => $max]);
            }
        }

        if ($row['learning_area'] === '' || $row['strand'] === '') {
            $problems[] = __('curriculum.import.missing');
        }

        if (preg_match(self::NUMBER, $row['strand_number']) !== 1) {
            $problems[] = __('curriculum.import.bad_number', ['column' => 'strand_number']);
        }

        if (($row['sub_strand_number'] === '') !== ($row['sub_strand'] === '')) {
            $problems[] = __('curriculum.import.sub_strand_pair');
        } elseif ($row['sub_strand_number'] !== '' && preg_match(self::NUMBER, $row['sub_strand_number']) !== 1) {
            $problems[] = __('curriculum.import.bad_number', ['column' => 'sub_strand_number']);
        }

        return $problems;
    }

    /**
     * @return array<int, list<string>>
     */
    private static function csvLines(string $path): array
    {
        $handle = fopen($path, 'r');

        if ($handle === false) {
            throw new RuntimeException('unreadable');
        }

        $lines = [];
        $number = 0;

        try {
            while (($cells = fgetcsv($handle, escape: '')) !== false) {
                $lines[++$number] = array_map(fn ($cell) => (string) $cell, $cells);

                if ($number > self::MAX_ROWS + 1) {
                    break;
                }
            }
        } finally {
            fclose($handle);
        }

        return $lines;
    }
}
