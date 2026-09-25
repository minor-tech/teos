<?php

// app/Support/Learners/PastedLearners.php

namespace App\Support\Learners;

/**
 * Reads learners typed or pasted one per line, in whatever order the teacher has them:
 *
 *   0457 Amani Otieno F
 *   Amani Otieno, 0457, Girl
 *   1.  0458  BRIAN KIPROP  M       (a numbered list: the "1." is dropped)
 *   0459<TAB>Wanjiru Kamau<TAB>F    (pasted from Excel)
 *
 * The admission number is the first part containing a digit, the gender an M/F/Male/Female/Boy/Girl
 * part, and the rest is the name. Nothing is judged here; ImportLearners checks the rows.
 */
final class PastedLearners
{
    public const MAX_LINES = 300;

    /** Whole words read as a gender when typed at the start or end of a line. */
    private const GENDER_WORDS = ['m', 'f', 'male', 'female', 'boy', 'girl'];

    /**
     * @return list<array{line: int, admission_number: string, full_name: string, gender: string}>
     */
    public static function parse(string $text): array
    {
        $rows = [];
        $number = 0;

        foreach (preg_split('/\R/u', $text) ?: [] as $line) {
            $number++;
            $line = trim(str_replace("\u{A0}", ' ', $line));

            if ($line === '') {
                continue;
            }

            $rows[] = ['line' => $number, ...(str_contains($line, "\t") || str_contains($line, ',') ? self::fromCells($line) : self::fromWords($line))];

            if (count($rows) >= self::MAX_LINES) {
                break;
            }
        }

        return $rows;
    }

    /**
     * @return array{admission_number: string, full_name: string, gender: string}
     */
    private static function fromCells(string $line): array
    {
        $cells = array_values(array_filter(array_map('trim', preg_split('/[\t,]/u', $line) ?: []), fn (string $cell) => $cell !== ''));

        // "1<TAB>0457<TAB>Amani": a leading serial number when another part also has a digit.
        if (count($cells) > 1 && ctype_digit($cells[0]) && strlen($cells[0]) <= 3 && self::countWithDigits(array_slice($cells, 1)) > 0) {
            array_shift($cells);
        }

        $admission = '';
        $gender = '';
        $names = [];

        foreach ($cells as $cell) {
            if ($admission === '' && preg_match('/\d/', $cell) === 1) {
                $admission = $cell;
            } elseif ($gender === '' && LearnerNames::gender($cell) !== null) {
                $gender = $cell;
            } elseif (preg_match('/\p{L}/u', $cell) === 1) {
                $names[] = $cell;
            }
        }

        return ['admission_number' => LearnerNames::admission($admission), 'full_name' => implode(' ', $names), 'gender' => $gender];
    }

    /**
     * @return array{admission_number: string, full_name: string, gender: string}
     */
    private static function fromWords(string $line): array
    {
        // "1." / "1)" / "1-" at the start is a list number.
        $line = (string) preg_replace('/^\d{1,3}\s*[.)\-]\s+/u', '', $line);
        $words = array_values(array_filter(explode(' ', $line), fn (string $word) => $word !== ''));

        // "1 0457 Amani Otieno": a short leading number followed by another number.
        if (count($words) > 2 && ctype_digit($words[0]) && strlen($words[0]) <= 3 && self::countWithDigits(array_slice($words, 1)) > 0) {
            array_shift($words);
        }

        $gender = '';
        foreach ([count($words) - 1, 0] as $index) {
            if (count($words) > 1 && isset($words[$index]) && in_array(mb_strtolower(trim($words[$index], '.()')), self::GENDER_WORDS, true)) {
                $gender = $words[$index];
                array_splice($words, $index, 1);

                break;
            }
        }

        $admission = '';
        foreach ($words as $index => $word) {
            if (preg_match('/\d/', $word) === 1) {
                $admission = $word;
                unset($words[$index]);

                break;
            }
        }

        return ['admission_number' => LearnerNames::admission($admission), 'full_name' => implode(' ', $words), 'gender' => $gender];
    }

    /**
     * @param  list<string>  $parts
     */
    private static function countWithDigits(array $parts): int
    {
        return count(array_filter($parts, fn (string $part) => preg_match('/\d/', $part) === 1));
    }
}
