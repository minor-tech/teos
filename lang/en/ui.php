<?php

// lang/en/ui.php

return [
    'app_name' => 'TEOS',
    'skip_to_content' => 'Skip to main content',
    'close' => 'Close',
    'loading' => 'Loading…',
    'show' => 'Show',
    'hide' => 'Hide',
    'home' => 'home',
    'back' => 'Back',
    'table' => 'Table, scrolls sideways',

    'nav' => [
        'main' => 'Main navigation',
        'sections' => 'All sections',
    ],

    'form' => [
        'saving' => 'Saving…',
        'saved' => 'Saved.',
        'retry' => 'Try again',
        'network_error' => "Couldn't save. Check your connection and try again. What you typed is still here.",
        'server_error' => "Something went wrong on our side, so it wasn't saved. What you typed is still here.",
        'session_expired' => 'This page was open for a long time, so we refreshed it. Press "Try again" to save.',
        'too_many_attempts' => 'Too many tries. Wait a minute, then try again. What you typed is still here.',
        'invalid' => 'Please check the highlighted fields.',
    ],

    // The shared review grid (<x-review-grid>).
    'review' => [
        'row' => 'Row :number',
        'line' => 'line',
        'skipped' => 'Skipped',
        'needs_fix' => 'Needs a fix',
        'check_highlighted' => 'Check the highlighted boxes',
        'doubtful' => 'check this',
        'summary' => 'What TEOS read',
        'read' => 'Rows read',
        'to_check' => 'To check',
        'will_save' => 'Will be saved',
        'key_doubtful' => 'Amber: TEOS was not sure, check it',
        'key_problem' => 'Red: needs a fix before saving',
        'key_skipped' => '{1} 1 row skipped (not saved)|[2,*] :count rows skipped (not saved)',
    ],
];
