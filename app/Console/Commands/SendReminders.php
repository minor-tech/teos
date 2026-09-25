<?php

// app/Console/Commands/SendReminders.php

namespace App\Console\Commands;

use App\Services\Reminders\ReminderEngine;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('teos:send-reminders')]
#[Description('Send the reminders due this minute (runs every minute from the scheduler)')]
class SendReminders extends Command
{
    public function handle(ReminderEngine $engine): int
    {
        $sent = $engine->run(now()->startOfMinute());

        $this->components->info("Sent {$sent} reminders.");

        return self::SUCCESS;
    }
}
