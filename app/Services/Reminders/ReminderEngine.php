<?php

// app/Services/Reminders/ReminderEngine.php

namespace App\Services\Reminders;

use App\Notifications\ReminderNotification;
use App\Support\Reminders\ReminderSettings;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * The one engine for every reminder. Each minute (teos:send-reminders) it asks every source what is
 * due, then for each reminder: skips inactive users, reminders the teacher turned off, quiet hours
 * and email reminders without an address; sends each key once only (reminder_logs); and hands the
 * rest to Laravel notifications (queued) on the reminder's channel. SMS would be one more channel.
 */
class ReminderEngine
{
    /**
     * @return int how many reminders were sent
     */
    public function run(Carbon $now): int
    {
        $sent = 0;

        /** @var list<class-string<ReminderSource>> $sources */
        $sources = config('teos.reminders.sources', []);

        foreach ($sources as $sourceClass) {
            try {
                foreach (app($sourceClass)->due($now) as $reminder) {
                    $sent += (int) $this->send($reminder, $now);
                }
            } catch (Throwable $exception) {
                // One broken source must not stop the others.
                Log::error('Reminder source failed', ['source' => $sourceClass, 'error' => $exception->getMessage()]);
                report($exception);
            }
        }

        return $sent;
    }

    private function send(Reminder $reminder, Carbon $now): bool
    {
        $user = $reminder->user;

        if (! $user->is_active || $user->school_id === null) {
            return false;
        }

        $settings = ReminderSettings::for($user);

        if (! $settings->enabled($reminder->type) || $settings->isQuiet($now)) {
            return false;
        }

        if ($reminder->type->channel() === 'mail' && $settings->email() === null) {
            return false;
        }

        $new = DB::table('reminder_logs')->insertOrIgnore([
            'user_id' => $user->id,
            'key' => mb_substr($reminder->key, 0, 120),
            'sent_at' => $now,
        ]);

        if ($new === 0) {
            return false;
        }

        $user->notify(new ReminderNotification($reminder));

        return true;
    }
}
