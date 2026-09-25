<?php

// app/Support/Learners/LearnerNames.php

namespace App\Support\Learners;

use App\Enums\Gender;

/**
 * Small helpers for learner names and genders as they arrive from pasted lists, spreadsheets and
 * scans: tidy spacing and ALL-CAPS, split a full name, read "M", "Girl", "female"...
 */
final class LearnerNames
{
    /**
     * "  AMANI   ACHIENG " -> "Amani Achieng". Mixed-case names are kept as typed.
     */
    public static function tidy(string $name): string
    {
        $name = trim((string) preg_replace('/\s+/u', ' ', $name));

        if ($name !== '' && preg_match('/\p{L}/u', $name) === 1 && mb_strtoupper($name) === $name) {
            $name = mb_convert_case(mb_strtolower($name), MB_CASE_TITLE);
        }

        return $name;
    }

    /**
     * Splits a full name: first word = first name, last word = last name, anything between = middle.
     * With $surnameFirst the first word is the last name instead ("Otieno Amani Achieng").
     *
     * @return array{first_name: string, middle_name: string, last_name: string}
     */
    public static function split(string $fullName, bool $surnameFirst = false): array
    {
        $words = array_values(array_filter(explode(' ', self::tidy($fullName)), fn (string $word) => $word !== ''));

        if ($words === []) {
            return ['first_name' => '', 'middle_name' => '', 'last_name' => ''];
        }

        if (count($words) === 1) {
            return ['first_name' => $words[0], 'middle_name' => '', 'last_name' => ''];
        }

        $last = $surnameFirst ? array_shift($words) : array_pop($words);
        $first = array_shift($words);

        return ['first_name' => (string) $first, 'middle_name' => implode(' ', $words), 'last_name' => (string) $last];
    }

    /**
     * "M", "male", "Boy" -> male; "F", "female", "Girl" -> female; anything else -> null.
     */
    public static function gender(string $value): ?Gender
    {
        return match (mb_strtolower(trim($value, " \t.\u{A0}"))) {
            'm', 'male', 'boy', 'b' => Gender::Male,
            'f', 'female', 'girl', 'g' => Gender::Female,
            default => null,
        };
    }

    /**
     * Admission numbers keep leading zeros and inner characters ("0457", "2023/045"); only spaces go.
     */
    public static function admission(string $value): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $value));
    }
}
