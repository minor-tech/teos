<?php

// routes/console.php
// Scheduled tasks. The server needs `php artisan schedule:run` every minute and a queue worker
// (`php artisan queue:work`) running all the time: reminders and scans are sent through the queue.

use Illuminate\Support\Facades\Schedule;

Schedule::command('teos:prune-pending-signups')->daily();
Schedule::command('teos:prune-password-resets')->daily();
// Scan photos are kept 7 days at most (usually deleted as soon as they're read).
Schedule::command('teos:prune-scans')->hourly();
Schedule::command('teos:prune-teaching-materials')->daily();
// Reminders due this minute (next lesson, scans waiting, morning summary...).
Schedule::command('teos:send-reminders')->everyMinute()->withoutOverlapping(5);
Schedule::command('teos:prune-reminders')->daily();
