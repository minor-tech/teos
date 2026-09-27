<?php

// app/Enums/AttendanceStatus.php

namespace App\Enums;

/**
 * A learner's mark in a daily register. Present is the default: the teacher only taps the exceptions.
 */
enum AttendanceStatus: string
{
    case Present = 'present';
    case Absent = 'absent';
    case Late = 'late';
    case Excused = 'excused';

    public function label(): string
    {
        return __('attendance.status.'.$this->value);
    }

    /**
     * One letter for buttons and the printed register: P, A, L, E.
     */
    public function letter(): string
    {
        return __('attendance.letter.'.$this->value);
    }

    /**
     * The mark on the register, like the paper book: a tick for present, A, L or E otherwise.
     */
    public function symbol(): string
    {
        return $this === self::Present ? '✓' : $this->letter();
    }

    /**
     * Counted as in school (late learners were there).
     */
    public function attended(): bool
    {
        return $this === self::Present || $this === self::Late;
    }

    /**
     * @return array<string, string> value => label, for dropdowns
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $status) {
            $options[$status->value] = $status->label();
        }

        return $options;
    }
}
