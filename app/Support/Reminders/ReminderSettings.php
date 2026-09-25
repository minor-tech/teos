<?php

// app/Support/Reminders/ReminderSettings.php

namespace App\Support\Reminders;

use App\Enums\ReminderType;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * A teacher's reminder choices (users.reminder_settings, null = config('teos.reminders.defaults')):
 * which reminders, how early, quiet hours, and where the morning summary email goes.
 */
final class ReminderSettings
{
    /**
     * @param  array<string, mixed>  $values
     */
    private function __construct(public readonly array $values, private readonly ?string $accountEmail) {}

    public static function for(User $user): self
    {
        /** @var array<string, mixed> $defaults */
        $defaults = config('teos.reminders.defaults');

        return new self([...$defaults, ...array_intersect_key($user->reminder_settings ?? [], $defaults)], $user->email);
    }

    public function enabled(ReminderType $type): bool
    {
        return (bool) ($this->values[$type->value] ?? false);
    }

    public function nextLessonMinutes(): int
    {
        return (int) $this->values['next_lesson_minutes'];
    }

    public function attendanceTime(): string
    {
        return (string) $this->values['attendance_time'];
    }

    public function morningSummaryTime(): string
    {
        return (string) $this->values['morning_summary_time'];
    }

    /**
     * The address for email reminders: the one chosen in the settings, else the account's.
     */
    public function email(): ?string
    {
        $email = trim((string) ($this->values['email'] ?? '')) ?: $this->accountEmail;

        return $email !== null && $email !== '' ? $email : null;
    }

    /**
     * Inside quiet hours (e.g. 18:00–06:00, crossing midnight) nothing is sent.
     */
    public function isQuiet(Carbon $at): bool
    {
        $start = (string) $this->values['quiet_start'];
        $end = (string) $this->values['quiet_end'];
        $time = $at->format('H:i');

        if ($start === $end) {
            return false;
        }

        return $start < $end
            ? $time >= $start && $time < $end
            : $time >= $start || $time < $end;
    }
}
