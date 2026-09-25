<?php

// app/Enums/Gender.php

namespace App\Enums;

/**
 * Learner gender, as KNEC records it.
 */
enum Gender: string
{
    case Male = 'male';
    case Female = 'female';

    public function label(): string
    {
        return __('learners.gender.'.$this->value);
    }

    /**
     * @return array<string, string> value => label, for dropdowns
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $gender) {
            $options[$gender->value] = $gender->label();
        }

        return $options;
    }
}
