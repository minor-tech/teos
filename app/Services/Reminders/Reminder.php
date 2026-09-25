<?php

// app/Services/Reminders/Reminder.php

namespace App\Services\Reminders;

use App\Enums\ReminderType;
use App\Models\User;

/**
 * One reminder due for one teacher. $key makes it unique for that teacher (the engine never sends
 * the same key twice), e.g. "next_lesson:2026-09-28:3".
 */
final readonly class Reminder
{
    /**
     * @param  list<string>  $lines  more detail (the email body; in-app shows the first line)
     */
    public function __construct(
        public User $user,
        public ReminderType $type,
        public string $key,
        public string $title,
        public array $lines = [],
        public ?string $url = null,
    ) {}
}
