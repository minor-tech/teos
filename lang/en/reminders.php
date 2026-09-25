<?php

// lang/en/reminders.php

return [
    'title' => 'Reminders',
    'back' => '← Reminders',
    'none' => 'No reminders yet.',
    'unread' => '{1} Reminders: 1 unread|[2,*] Reminders: :count unread',
    'mark_all_read' => 'Mark all as read',
    'all_read' => 'All reminders marked as read.',
    'open_teos' => 'Open TEOS',
    'signature' => 'TEOS',

    'types' => [
        'next_lesson' => 'Next lesson',
        'attendance' => 'Register not marked',
        'scans_waiting' => 'Scans ready to check',
        'task_due' => 'Planner tasks due',
        'sba_deadline' => 'SBA deadlines',
        'morning_summary' => 'Morning summary email',
    ],
    'help' => [
        'next_lesson' => 'A reminder in TEOS before each lesson in your timetable.',
        'attendance' => "A reminder in TEOS when a class register isn't marked by the time you choose.",
        'scans_waiting' => 'A reminder in TEOS when a scan has been read and is waiting for you to check it.',
        'task_due' => 'A reminder in TEOS when a task in your planner is due.',
        'sba_deadline' => 'A reminder in TEOS a week and two days before a KNEC SBA deadline, if learners are still missing a score.',
        'morning_summary' => "An email on school mornings with today's lessons and what is waiting.",
    ],

    'next_lesson' => 'Next: :lesson at :time',
    'scan_ready' => 'Your :kind is ready to check',
    'scan_ready_help' => 'Nothing is saved until you check it.',
    'summary_title' => 'Your day: :date',
    'attendance' => ":class register isn't marked yet",
    'task_due_at' => ':title at :time',
    'task_due_today' => 'Due today: :title',

    'settings' => [
        'title' => 'Reminder settings',
        'how_early' => 'How early',
        'minutes_before' => ':minutes minutes before',
        'attendance_time' => 'Remind me if not marked by',
        'summary_time' => 'Send it at',
        'email' => 'Email address for the summary',
        'email_help_account' => 'Leave empty to use :email.',
        'email_help_none' => 'Add an email address to get the morning summary.',
        'quiet' => 'Quiet hours',
        'quiet_from' => 'From',
        'quiet_to' => 'To',
        'quiet_help' => 'No reminders are sent between these times.',
        'save' => 'Save settings',
        'saved' => 'Reminder settings saved.',
    ],
];
