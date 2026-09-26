<?php

// lang/en/errors.php

return [
    'go_home' => 'Go to home',
    'go_back' => 'Go back',

    '403' => [
        'title' => 'Not allowed',
        'message' => "You don't have permission to open this page.",
    ],
    '404' => [
        'title' => 'Page not found',
        'message' => "We couldn't find this page. It may have moved, or the link may be wrong.",
    ],
    '419' => [
        'title' => 'Page expired',
        'message' => 'This page was open for too long. Go back, reload the page and try again.',
    ],
    '429' => [
        'title' => 'Too many tries',
        'message' => "You've tried this too many times. Please wait a minute and try again.",
    ],
    '500' => [
        'title' => 'Something went wrong',
        'message' => "It's not your fault. Please try again in a moment.",
    ],
    '503' => [
        'title' => 'Back in a few minutes',
        'message' => 'TEOS is being updated. Nothing you saved is lost. Please try again shortly.',
    ],
];
