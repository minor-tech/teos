<?php

// lang/en/ui_kit.php

return [
    'title' => 'UI kit',
    'intro' => 'Every TEOS component in one place, in the current theme. Only visible in the local environment.',

    'sections' => [
        'colours' => 'Colours',
        'page_header' => 'Page header',
        'stats' => 'Number cards',
        'toasts' => 'Toasts',
        'chart' => 'Chart',
        'table_card' => 'Table (cards on phones)',
        'typography' => 'Typography',
        'buttons' => 'Buttons',
        'forms' => 'Form fields',
        'alerts' => 'Alerts',
        'status' => 'Status and levels',
        'lists' => 'Lists and cards',
        'grid' => 'Tap grid',
        'tables' => 'Wide tables',
        'empty_state' => 'Empty state',
        'loading' => 'Loading states',
        'badges' => 'Badges and cards',
        'safe_form' => 'Save with retry',
        'error_pages' => 'Error pages',
    ],

    'colours' => [
        'brand' => 'Brand',
        'text' => 'Text and surfaces',
        'semantic' => 'Meaning',
        'levels' => 'Performance levels',
        'primary' => 'Primary',
        'primary-strong' => 'Primary strong',
        'secondary' => 'Light blue',
        'secondary-soft' => 'Light blue tint',
        'ink' => 'Ink (headings)',
        'text-body' => 'Body text',
        'muted' => 'Muted',
        'border' => 'Border',
        'surface' => 'Surface',
        'background' => 'Background',
        'success' => 'Success',
        'warning' => 'Warning',
        'danger' => 'Danger',
        'info' => 'Info',
        'scale' => ':name scale',
    ],

    'typography' => [
        'display' => 'TEOS does the paperwork',
        'heading_1' => 'Grade 8 East register',
        'heading_2' => 'Integrated Science, Term 2',
        'heading_3' => 'Who needs help this week',
        'heading_4' => 'Strand 2.1 Mixtures',
        'body' => 'Body text. Grade 8 East has 45 learners and 3 lessons of Integrated Science this week. Achieng Otieno, Kiprotich Kibet and Wanjiru Njoroge are missing a score.',
        'muted' => 'Muted text for hints and labels.',
        'small' => 'Small text for extra details.',
        'link' => 'A text link',
        'numbers' => 'Tabular numbers line up',
        'fonts' => 'One family: DM Sans, with tabular numbers for marks and totals.',
    ],

    'buttons' => [
        'primary' => 'Save register',
        'secondary' => 'Scan a list',
        'neutral' => 'Cancel',
        'outline' => 'Add another',
        'ghost' => 'Skip for now',
        'success' => 'Mark all present',
        'warning' => 'Review',
        'danger' => 'Delete',
        'link' => 'See all',
        'small' => 'Small',
        'large' => 'Large',
        'disabled' => 'Disabled',
        'loading' => 'Saving…',
        'full_width' => 'Full-width main action',
        'icon' => 'Reminders',
    ],

    'forms' => [
        'name' => 'Full name',
        'name_help' => 'As it appears on the class list.',
        'phone' => 'Phone number',
        'phone_error' => 'Enter a valid phone number, e.g. 0712345678.',
        'grade' => 'Grade',
        'grade_placeholder' => 'Choose a grade',
        'grade_7' => 'Grade 7',
        'grade_8' => 'Grade 8',
        'grade_9' => 'Grade 9',
        'notes' => 'Notes',
        'remember' => 'Remember this choice',
        'switch' => 'Email me a morning summary',
        'segmented' => 'View',
        'day' => 'Day',
        'week' => 'Week',
        'term' => 'Term',
    ],

    'alerts' => [
        'info' => 'Term 3 starts on Monday.',
        'success' => 'Attendance saved for Grade 8 East.',
        'warning' => '12 learners are missing a score.',
        'danger' => 'This could not be saved.',
        'dismissible' => 'You can close this message.',
    ],

    'status' => [
        'attendance' => 'Attendance',
        'levels' => 'Performance levels (always with the level text)',
        'tasks' => 'Tasks',
    ],

    'header' => [
        'title' => 'Grade 8 East register',
        'back' => 'Attendance',
        'description' => 'Friday 25 September. Marked by Peter Odhiambo at 08:09.',
        'primary' => 'Add learners',
        'secondary' => 'Print',
    ],

    'lists' => [
        'stat_4' => 'Scans to check',
        'note_1' => '38 of 41 learners',
        'note_2' => 'Classes missing scores',
        'note_3' => 'Today or overdue',
        'note_4' => 'Ready for your review',
        'row_title' => 'Grade 8 East',
        'row_meta' => '45 learners · Integrated Science',
        'grouped' => 'Grouped list',
        'reminders' => 'Reminder settings',
        'password' => 'Change password',
        'stat_1' => 'Present today',
        'stat_2' => 'Missing scores',
        'stat_3' => 'Tasks due',
    ],

    'grid' => [
        'intro' => 'Tap to mark. Everyone starts present.',
        'learners' => ['Achieng Otieno', 'Kiprotich Kibet', 'Wanjiru Njoroge'],
    ],

    'tables' => [
        'intro' => 'Wide grids scroll inside their own box; the header row and learner names stay put.',
        'learner' => 'Learner',
    ],

    'empty_state' => [
        'title' => 'No classes yet',
        'text' => 'Add your first class to start taking attendance.',
        'action' => 'Add a class',
    ],

    'loading' => [
        'spinner' => 'Loading learners…',
    ],

    'badges' => [
        'new' => 'New',
        'done' => 'Done',
        'due' => 'Due soon',
        'card_title' => 'Grade 8 East',
        'card_text' => '45 learners · Integrated Science',
    ],

    'demo' => [
        'intro' => 'Try each outcome. To test a lost connection, turn off mobile data or Wi-Fi, then press Save.',
        'name' => 'Learner name',
        'name_help' => 'Leave empty to see a validation error.',
        'outcome' => 'What should happen?',
        'outcomes' => [
            'success' => 'Save works',
            'slow' => 'Slow connection (3 seconds)',
            'server_error' => 'Server error',
            'session_expired' => 'Page expired',
        ],
        'submit' => 'Save',
        'saved' => 'Saved :name.',
    ],

    'error_pages' => [
        'intro' => 'Open each error page.',
    ],
];
