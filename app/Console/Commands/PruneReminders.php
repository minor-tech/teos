<?php

// app/Console/Commands/PruneReminders.php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('teos:prune-reminders')]
#[Description('Delete old reminder logs and old in-app reminders (runs daily)')]
class PruneReminders extends Command
{
    public function handle(): int
    {
        $logs = DB::table('reminder_logs')->where('sent_at', '<', now()->subDays(30))->delete();

        // Read reminders go after 30 days, unread ones after 90.
        $notifications = DB::table('notifications')
            ->where(fn ($query) => $query
                ->where(fn ($read) => $read->whereNotNull('read_at')->where('created_at', '<', now()->subDays(30)))
                ->orWhere('created_at', '<', now()->subDays(90)))
            ->delete();

        $this->components->info("Deleted {$logs} reminder logs and {$notifications} old reminders.");

        return self::SUCCESS;
    }
}
