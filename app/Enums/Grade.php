<?php

// app/Enums/Grade.php

namespace App\Enums;

/**
 * Junior School grades. Primary and senior school come later: add their grades here.
 */
enum Grade: int
{
    case Seven = 7;
    case Eight = 8;
    case Nine = 9;

    public function label(): string
    {
        return __('classes.grade', ['number' => $this->value]);
    }

    /**
     * @return array<int, string> value => label, for dropdowns
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $grade) {
            $options[$grade->value] = $grade->label();
        }

        return $options;
    }
}
