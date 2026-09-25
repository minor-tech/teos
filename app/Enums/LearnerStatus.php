<?php

// app/Enums/LearnerStatus.php

namespace App\Enums;

/**
 * Where a learner stands. "Transferred" and "Left" are the normal way out; nothing is lost.
 */
enum LearnerStatus: string
{
    case Active = 'active';
    case Transferred = 'transferred';
    case Left = 'left';

    public function label(): string
    {
        return __('learners.status.'.$this->value);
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
