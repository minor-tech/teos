<?php

// app/Support/PhoneNumber.php

namespace App\Support;

/**
 * The one place Kenyan mobile numbers are normalised and formatted.
 *
 * Accepted input (spaces, dashes and brackets are ignored):
 *   07XXXXXXXX, 01XXXXXXXX, 2547XXXXXXXX, 2541XXXXXXXX, +2547XXXXXXXX, +2541XXXXXXXX
 *
 * Stored as:    +2547XXXXXXXX / +2541XXXXXXXX
 * Displayed as: 07XXXXXXXX / 01XXXXXXXX
 */
final class PhoneNumber
{
    /**
     * Return the stored (international) form, or null if the input is not a valid Kenyan mobile number.
     */
    public static function normalise(?string $input): ?string
    {
        if ($input === null) {
            return null;
        }

        $digits = preg_replace('/[\s\-()]/u', '', trim($input));

        if (preg_match('/^(?:\+254|254|0)([17]\d{8})$/', (string) $digits, $matches) !== 1) {
            return null;
        }

        return '+254'.$matches[1];
    }

    public static function isValid(?string $input): bool
    {
        return self::normalise($input) !== null;
    }

    /**
     * The local form people know (07XXXXXXXX / 01XXXXXXXX), or null if the number is not valid.
     */
    public static function display(?string $input): ?string
    {
        $normalised = self::normalise($input);

        return $normalised === null ? null : '0'.substr($normalised, 4);
    }
}
