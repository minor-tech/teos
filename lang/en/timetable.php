<?php

// lang/en/timetable.php

return [
    'nav' => 'Timetable',
    'title' => 'My timetable',
    'back' => '← My timetable',
    'tabs' => [
        'today' => 'Today',
        'week' => 'Week',
        'edit' => 'Set',
    ],

    'slot' => ':class · :area',
    'lesson' => 'Lesson :number',
    'lesson_column' => 'Lesson',
    'free' => 'Free',
    'now' => 'Now',
    'next' => 'Next',
    'break' => [
        'short' => 'Short break',
        'long' => 'Long break',
        'lunch' => 'Lunch',
    ],

    'days' => [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'],
    'days_short' => [1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun'],

    'no_assignments' => 'Choose what you teach first',
    'no_assignments_help' => 'Your timetable uses the classes and learning areas you teach.',
    'choose_teaching' => 'Choose what I teach',
    'empty' => 'Your timetable is empty',
    'empty_help' => 'Set one day, then copy it to the others. It takes about two minutes.',
    'set_up' => 'Set my timetable',
    'no_school_today' => 'No lessons today',
    'next_school_day' => 'Next school day: :day.',
    'week_help' => 'Tap a day to change it.',
    'edit_day' => 'Change :day',

    'choose_day' => 'Day',
    'save_day' => 'Save :day',
    'day_saved' => '{0} :day saved: no lessons.|{1} :day saved: 1 lesson.|[2,*] :day saved: :count lessons.',
    'copy_title' => 'Copy :day to other days',
    'copy_help' => "Their lessons are replaced with :day's. Save :day first.",
    'copy' => 'Copy to the ticked days',
    'copied' => '{1} :day copied to 1 day.|[2,*] :day copied to :count days.',
    'choose_days' => 'Tick at least one other school day.',
    'not_yours' => 'Choose one of the classes and learning areas you teach.',
    'not_a_school_day' => 'That is not a school day.',

    'school_day' => [
        'link' => 'Lesson times and school days',
        'title' => 'The school day',
        'intro_edit' => 'Lesson times for everyone at your school. Changing them changes every teacher\'s timetable times.',
        'intro_view' => 'Lesson times for everyone at your school. Your school admin can change them.',
        'defaults' => 'These are TEOS\'s usual times until someone at your school changes them.',
        'start' => 'First lesson starts at',
        'lesson_minutes' => 'Minutes per lesson',
        'lessons' => 'Lessons per day',
        'after' => 'After',
        'after_lesson' => 'lesson :number',
        'no_break' => 'No break',
        'minutes' => 'Minutes',
        'days' => 'School days',
        'days_required' => 'Tick at least one school day.',
        'too_long' => 'The day would end after 7 pm. Check the lessons and breaks.',
        'save' => 'Save the school day',
        'saved' => 'School day saved.',
        'preview' => 'The day',
    ],
];
