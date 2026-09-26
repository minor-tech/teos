<?php

// lang/en/today.php

return [
    'nav' => 'Today',
    'to_do' => 'Waiting for you',
    'to_do_help' => 'Only what needs doing today.',
    'all_clear' => 'Nothing is waiting for you right now.',
    'all_clear_help' => 'New things will show here as they come in.',
    'see_day' => "See today's lessons",
    'register_not_marked' => ':class register not marked yet',
    'tasks_due' => '{1} 1 planner task due|[2,*] :count planner tasks due',
    'sba_missing' => '{1} SBA: 1 class still has learners missing a score (due :date)|[2,*] SBA: :count classes still have learners missing a score (next due :date)',
    'scans_waiting' => '{1} 1 scan is ready to check|[2,*] :count scans are ready to check',

    'take_attendance' => 'Take attendance',
    'actions' => [
        'register' => 'Mark',
        'scans' => 'Review',
        'tasks' => 'Open',
        'sba' => 'See gaps',
    ],

    'stats' => [
        'attendance' => 'Present today',
        'attendance_value' => ':rate%',
        'attendance_note' => ':present of :total learners',
        'attendance_none' => 'No register marked yet',
        'registers' => '{0} No classes to mark|[1,*] :marked of :classes registers marked',
        'scans' => 'Scans to check',
        'scans_note' => '{0} Nothing to check|{1} Ready for your review|[2,*] Ready for your review',
        'sba' => 'SBA gaps',
        'sba_note' => '{0} Every score is in|[1,*] Classes missing scores',
        'tasks' => 'Tasks due',
        'tasks_note' => '{0} All done|[1,*] Today or overdue',
        'days_label' => 'Attendance on the last five school days: :days',
        'no_days' => 'No registers marked in the last two weeks yet.',
    ],

    'quick' => [
        'title' => 'Quick actions',
        'scan' => 'Photograph a list',
        'task' => 'Add a task',
        'learners' => 'Add learners',
        'timetable' => 'My timetable',
    ],

    'lesson' => [
        'now' => 'Now',
        'next' => 'Next lesson',
        'none' => 'No more lessons today',
        'free' => 'Free',
        'then' => 'Then',
    ],

    'setup' => [
        'progress' => ':done of :total done',
        'next' => 'Next: :step',
    ],

    'week' => [
        'title' => 'Attendance this week',
        'insight' => 'Average :rate% this week, :change from last week',
        'insight_flat' => 'Average :rate% this week, the same as last week',
        'insight_first' => 'Average :rate% this week',
        'empty' => 'The chart fills in as you mark registers.',
        'this' => 'This week',
        'last' => 'Last week',
        'table' => 'View as table',
        'day' => 'Day',
        'up' => 'up :points points',
        'down' => 'down :points points',
    ],
    'trend' => [
        'up' => 'Up',
        'down' => 'Down',
        'same' => 'No change',
        'no_change' => 'Same',
        'since_yesterday' => 'since yesterday',
        'since_day' => 'since :day',
        'vs_last_week' => 'vs last week',
        'points' => ' pts',
    ],
];
