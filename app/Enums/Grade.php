<?php

// app/Enums/Grade.php

namespace App\Enums;

/**
 * Every CBE grade TEOS supports: pre-primary (PP1, PP2), primary (Grades 1–6) and Junior School
 * (Grades 7–9). Stored as a signed number so the grades sort in order and "next grade" is +1:
 * PP1 = -1, PP2 = 0, Grade 1 = 1 ... Grade 9 = 9. Each school picks the grades it uses (App\Support\SchoolGrades).
 */
enum Grade: int
{
    case PP1 = -1;
    case PP2 = 0;
    case One = 1;
    case Two = 2;
    case Three = 3;
    case Four = 4;
    case Five = 5;
    case Six = 6;
    case Seven = 7;
    case Eight = 8;
    case Nine = 9;

    /** The grades every school used before TEOS supported more (Junior School). */
    public const JUNIOR = [self::Seven, self::Eight, self::Nine];

    public function label(): string
    {
        return $this->isPrePrimary()
            ? __('classes.pre_primary', ['number' => $this->value + 2])
            : __('classes.grade', ['number' => $this->value]);
    }

    /**
     * A short form for tight spaces and lists ("PP1", "G4").
     */
    public function short(): string
    {
        return $this->isPrePrimary() ? 'PP'.($this->value + 2) : 'G'.$this->value;
    }

    public function isPrePrimary(): bool
    {
        return $this->value <= 0;
    }

    public function band(): GradeBand
    {
        return match (true) {
            $this->value <= 0 => GradeBand::PrePrimary,
            $this->value <= 3 => GradeBand::LowerPrimary,
            $this->value <= 6 => GradeBand::UpperPrimary,
            default => GradeBand::JuniorSchool,
        };
    }

    public function next(): ?self
    {
        return self::tryFrom($this->value + 1);
    }

    /**
     * Reads a grade as people write it: "PP1", "pp 2", "7", "Grade 7", "G7". Null when it isn't one.
     */
    public static function parse(mixed $value): ?self
    {
        if ($value instanceof self) {
            return $value;
        }

        if (is_int($value)) {
            return self::tryFrom($value);
        }

        $text = strtolower(preg_replace('/\s+/', '', trim((string) $value)) ?? '');

        if (preg_match('/^pp([12])$/', $text, $match) === 1) {
            return self::tryFrom((int) $match[1] - 2);
        }

        if (preg_match('/^(?:grade|g)?(-?\d)$/', $text, $match) === 1) {
            return self::tryFrom((int) $match[1]);
        }

        return null;
    }

    /**
     * @param  list<self>|null  $grades  only these (default: every grade)
     * @return array<int, string> value => label, for dropdowns
     */
    public static function options(?array $grades = null): array
    {
        $options = [];

        foreach ($grades ?? self::cases() as $grade) {
            $options[$grade->value] = $grade->label();
        }

        return $options;
    }

    /**
     * Grades from stored numbers, in order, unknown values dropped.
     *
     * @param  iterable<mixed>|null  $values
     * @return list<self>
     */
    public static function list(?iterable $values): array
    {
        $grades = [];

        foreach ($values ?? [] as $value) {
            $grade = self::parse($value);
            if ($grade !== null) {
                $grades[$grade->value] = $grade;
            }
        }

        ksort($grades);

        return array_values($grades);
    }
}
