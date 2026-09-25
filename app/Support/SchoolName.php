<?php

// app/Support/SchoolName.php

namespace App\Support;

/**
 * The one place school names are simplified and compared, for search and duplicate checks.
 *
 * "Kamukunji Junior School", "KAMUKUNJI J.S." and "kamukunji js" all simplify to "kamukunji".
 * The ignored words live in config('teos.schools.ignored_name_words').
 */
final class SchoolName
{
    public static function normalise(string $name): string
    {
        $words = self::words($name);
        $ignored = config('teos.schools.ignored_name_words', []);
        $kept = array_values(array_filter($words, fn (string $word) => ! in_array($word, $ignored, true)));

        // A name made only of ignored words (e.g. "The Junior School") keeps all its words.
        return implode(' ', $kept === [] ? $words : $kept);
    }

    /**
     * Close but not the same: one contains the other, or they differ by 1–2 letters.
     * Both arguments must already be normalised.
     */
    public static function isClose(string $a, string $b): bool
    {
        if ($a === '' || $b === '' || $a === $b) {
            return false;
        }

        $shorter = strlen($a) <= strlen($b) ? $a : $b;
        $longer = $shorter === $a ? $b : $a;

        if (strlen($shorter) >= 4 && str_contains($longer, $shorter)) {
            return true;
        }

        return strlen($shorter) >= 5 && levenshtein($a, $b) <= 2;
    }

    /**
     * Lowercase words with punctuation removed ("J.S." becomes "js").
     *
     * @return list<string>
     */
    private static function words(string $name): array
    {
        $clean = mb_strtolower($name);
        $clean = (string) preg_replace("/[.'’]/u", '', $clean);
        $clean = (string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', $clean);

        return array_values(array_filter(explode(' ', trim($clean)), fn (string $word) => $word !== ''));
    }
}
