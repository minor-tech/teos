<?php

// app/Enums/TaskRepeat.php

namespace App\Enums;

use Illuminate\Support\Carbon;

/**
 * How a planner task repeats. The next one is made when the task is marked done.
 */
enum TaskRepeat: string
{
    case None = 'none';
    case Daily = 'daily';
    case Weekdays = 'weekdays';
    case Weekly = 'weekly';

    public function label(): string
    {
        return __('planner.repeat.'.$this->value);
    }

    /**
     * The due date after $date, or null for a task that doesn't repeat.
     */
    public function after(Carbon $date): ?Carbon
    {
        return match ($this) {
            self::None => null,
            self::Daily => $date->copy()->addDay(),
            self::Weekly => $date->copy()->addWeek(),
            self::Weekdays => $date->copy()->addWeekday(),
        };
    }

    /**
     * @return array<string, string> value => label, for dropdowns
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $repeat) {
            $options[$repeat->value] = $repeat->label();
        }

        return $options;
    }
}
