<?php

// lang/en/ui_kit.php

return [
    'title' => 'UI kit',
    'intro' => 'Every standard TEOS component in one place. Only visible in the local environment.',

    'sections' => [
        'colours' => 'Colours',
        'typography' => 'Typography',
        'buttons' => 'Buttons',
        'forms' => 'Form fields',
        'alerts' => 'Alerts',
        'empty_state' => 'Empty state',
        'loading' => 'Loading states',
        'badges' => 'Badges and cards',
        'safe_form' => 'Save with retry',
        'error_pages' => 'Error pages',
    ],

    'colours' => [
        'primary' => 'Primary',
        'accent' => 'Accent',
        'ink' => 'Ink (headings)',
        'text' => 'Body text',
        'muted' => 'Muted',
        'border' => 'Border',
        'surface' => 'Surface',
        'background' => 'Background',
        'success' => 'Success',
        'warning' => 'Warning',
        'danger' => 'Danger',
    ],

    'typography' => [
        'heading_1' => 'Heading 1',
        'heading_2' => 'Heading 2',
        'heading_3' => 'Heading 3',
        'heading_4' => 'Heading 4',
        'body' => 'Body text. Grade 8 East has 45 learners and 3 lessons of Integrated Science this week.',
        'muted' => 'Muted text for hints and labels.',
        'small' => 'Small text for extra details.',
        'link' => 'A text link',
    ],

    'buttons' => [
        'primary' => 'Save',
        'secondary' => 'Cancel',
        'outline' => 'Add another',
        'success' => 'Mark all present',
        'warning' => 'Review',
        'danger' => 'Delete',
        'link' => 'Skip for now',
        'small' => 'Small',
        'large' => 'Large',
        'disabled' => 'Disabled',
        'loading' => 'Saving…',
        'full_width' => 'Full-width main action',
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
    ],

    'alerts' => [
        'info' => 'Term 3 starts on Monday.',
        'success' => 'Attendance saved for Grade 8 East.',
        'warning' => '12 learners are missing a score.',
        'danger' => 'This could not be saved.',
        'dismissible' => 'You can close this message.',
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
        'intro' => 'Open each friendly error page.',
    ],
];
