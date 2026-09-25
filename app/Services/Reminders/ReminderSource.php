<?php

// app/Services/Reminders/ReminderSource.php

namespace App\Services\Reminders;

use Illuminate\Support\Carbon;

/**
 * Something that knows which reminders are due at a given minute (next lesson, attendance not
 * marked, a task due...). Listed in config('teos.reminders.sources'). A source only finds what is
 * due; the engine applies each teacher's settings, quiet hours and "never twice".
 */
interface ReminderSource
{
    /**
     * @return iterable<Reminder>
     */
    public function due(Carbon $now): iterable;
}
