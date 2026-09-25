<?php

// app/Enums/Level.php

namespace App\Enums;

/**
 * CBE performance levels, highest first. Points (4–1) are used to average levels.
 */
enum Level: string
{
    case Exceeding = 'EE';
    case Meeting = 'ME';
    case Approaching = 'AE';
    case Below = 'BE';

    public function label(): string
    {
        return __('assessments.levels.'.$this->value);
    }

    public function points(): int
    {
        return match ($this) {
            self::Exceeding => 4,
            self::Meeting => 3,
            self::Approaching => 2,
            self::Below => 1,
        };
    }

    public static function fromPoints(float $points): self
    {
        return match (true) {
            $points >= 3.5 => self::Exceeding,
            $points >= 2.5 => self::Meeting,
            $points >= 1.5 => self::Approaching,
            default => self::Below,
        };
    }
}
