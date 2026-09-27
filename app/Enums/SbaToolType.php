<?php

// app/Enums/SbaToolType.php

namespace App\Enums;

/**
 * The kinds of SBA tool in KNEC's schedule (circular KNEC/GEN/TD/CIR/CBA/2024/001, section 12.0).
 * "Project" covers KNEC's "project, practical & performance tasks" and "performance tasks".
 */
enum SbaToolType: string
{
    case WrittenTest = 'written_test';
    case Project = 'project';
    case Integrated = 'integrated';

    public function label(): string
    {
        return __('knec.tool_types.'.$this->value);
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return array_combine(array_map(fn (self $type) => $type->value, self::cases()), array_map(fn (self $type) => $type->label(), self::cases()));
    }

    /**
     * The tool type from how a circular or a reader words it.
     */
    public static function guess(string $text): ?self
    {
        $text = mb_strtolower($text);

        return match (true) {
            self::tryFrom($text) !== null => self::from($text),
            str_contains($text, 'integrated') => self::Integrated,
            str_contains($text, 'written') => self::WrittenTest,
            str_contains($text, 'project') || str_contains($text, 'practical') || str_contains($text, 'performance') => self::Project,
            default => null,
        };
    }
}
