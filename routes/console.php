<?php

// routes/console.php
// Scheduled tasks. The server needs `php artisan schedule:run` every minute (set up with hosting, Sprint 3.0).

use Illuminate\Support\Facades\Schedule;

Schedule::command('teos:prune-pending-signups')->daily();
Schedule::command('teos:prune-password-resets')->daily();
