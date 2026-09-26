<?php

// app/Enums/ReminderType.php

namespace App\Enums;

/**
 * The kinds of reminder TEOS sends. Each has an on/off setting per teacher (same key in
 * ReminderSettings) and one channel: the morning summary is an email, the rest are in-app.
 */
enum ReminderType: string
{
    case NextLesson = 'next_lesson';
    case Attendance = 'attendance';
    case ScansWaiting = 'scans_waiting';
    case TaskDue = 'task_due';
    case SbaDeadline = 'sba_deadline';
    case MorningSummary = 'morning_summary';

    public function label(): string
    {
        return __('reminders.types.'.$this->value);
    }

    public function help(): string
    {
        return __('reminders.help.'.$this->value);
    }

    /**
     * Laravel notification channel: "mail" or "database" (in-app).
     */
    public function channel(): string
    {
        return $this === self::MorningSummary ? 'mail' : 'database';
    }
}
