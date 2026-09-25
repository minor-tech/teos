<?php

// lang/en/scans.php

return [
    'my_scans' => 'My scans',
    'none' => 'No scans yet.',
    'back_to_learners' => '← Add many learners',
    'pages' => '{1} 1 page|[2,*] :count pages',
    'page' => 'Page',

    'kind' => [
        'class_list' => 'Class list photo',
    ],

    'create_title' => [
        'class_list' => 'Photo of a class list',
    ],
    'create_intro' => [
        'class_list' => 'Take a photo of a printed or handwritten class list. TEOS reads it, and you check every learner before anything is saved.',
    ],
    'tip_light' => 'Lay the page flat in good light and fill the photo with it.',
    'tip_page' => 'One photo per page; up to 10 pages.',
    'allowance' => 'You have :remaining of :total scan pages left this term.',
    'photos' => 'Photos',
    'take_photo' => 'Take a photo',
    'choose_photos' => 'Choose photos',
    'remove_photo' => 'Remove',
    'read_photos' => 'Read the photos',
    'privacy_note' => 'Photos are deleted as soon as they are read, and never kept longer than 7 days.',
    'uploading' => 'Sending your photos…',
    'upload_failed' => "Couldn't send the photos. Check your connection and try again. Your photos are still here.",
    'type_instead' => 'Type or paste the list instead',
    'cannot_add_learners' => 'In your school, the school admin adds learners.',

    'photos_required' => 'Add at least one photo.',
    'too_many_photos' => 'Up to :max photos at a time.',
    'photo_type' => 'Photos must be JPEG, PNG or WebP.',
    'photo_too_big' => 'This photo is too big. Try taking it again.',
    'allowance_used' => "You have :remaining of :total scan pages left this term, so these photos can't be read. You can still type or paste the list.",

    'sent' => 'Photos sent. Reading them now…',
    'reading_title' => 'Reading your photos',
    'reading' => 'Reading…',
    'reading_help' => 'This usually takes under a minute. You can leave this page: the result waits for you under My scans.',
    'failed_title' => "We couldn't read it",
    'retry' => 'Try reading it again',
    'new_photo' => 'Take a new photo',
    'cancel' => 'Cancel this scan',
    'discard' => 'Discard what was read',
    'cancelled' => 'Scan cancelled. Its photos are deleted.',
    'cannot_retry' => 'This scan can no longer be tried again. Please take a new photo.',
    'not_ready' => 'This scan is not ready to save.',
    'nothing_read' => "We couldn't find any learners in the photo.",
    'doubtful_rows' => '{1} 1 row has boxes to check (highlighted)|[2,*] :count rows have boxes to check (highlighted)',
    'ai_note' => 'Note from the reader: :note',

    'status' => [
        'waiting' => 'Waiting',
        'reading' => 'Reading',
        'ready' => 'Ready to check',
        'failed' => "Couldn't read",
        'saved' => 'Saved',
        'cancelled' => 'Cancelled',
    ],

    'errors' => [
        'not_configured' => "Scanning isn't set up yet. You can type or paste the list instead.",
        'over_budget' => 'Scanning is paused for the rest of this month. You can type or paste the list instead.',
        'unavailable' => 'The reading service is busy right now. Try again in a few minutes, or type the list instead.',
        'refused' => "This photo couldn't be read. Try a clearer photo, or type the list instead.",
        'invalid' => "We couldn't make sense of this photo. Try a clearer photo, or type the list instead.",
        'failed' => 'Something went wrong while reading. Try again, or type the list instead.',
        'photos_gone' => 'The photos are no longer here. Please take a new photo.',
        'trying_again' => 'The reading service is busy; trying again shortly…',
    ],
];
