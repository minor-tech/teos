<?php

// lang/en/calendar.php

return [
    'nav' => 'Calendar',
    'title' => 'School calendar',
    'intro' => 'The national calendar every school uses. Enter the Ministry of Education term dates each year.',
    'add_year' => 'Add a year',
    'edit_title' => ':year calendar',
    'empty' => 'No calendar yet',
    'empty_help' => 'Add the coming school year and its three terms.',
    'term_line' => 'Term :number: :from – :to',
    'half_term_line' => 'half-term :from – :to',

    'year' => 'Year',
    'term' => 'Term :number',
    'starts_on' => 'Opens',
    'ends_on' => 'Closes',
    'half_term_starts_on' => 'Half-term starts (optional)',
    'half_term_ends_on' => 'Half-term ends',
    'save' => 'Save calendar',
    'back' => 'Back',
    'saved' => 'The :year calendar is saved.',

    'errors' => [
        'ends_before_start' => 'A term must close after it opens.',
        'half_term_order' => 'Half-term must end on or after the day it starts.',
        'half_term_outside' => 'Half-term must fall inside Term :term.',
        'overlap' => 'Term :term must open after Term :previous closes.',
    ],

    'now_term' => 'Term :number, week :week',
    'now_half_term' => 'Term :number: half-term break',
    'now_holiday' => 'School holidays: Term :number opens on :date',
];
