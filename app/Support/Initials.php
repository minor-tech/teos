<?php

// app/Support/Initials.php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Up to two initials for an avatar ("Wanjiku Kamau" => "WK").
 */
class Initials
{
    public static function of(?string $name): string
    {
        return Str::of((string) $name)
            ->squish()
            ->explode(' ')
            ->filter()
            ->take(2)
            ->map(fn (string $part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('');
    }
}
