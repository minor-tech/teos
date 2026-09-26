<?php

// lang/en/attendance.php

return [
    'nav' => 'Attendance',
    'title' => 'Attendance',
    'back' => '← Attendance',
    'marked' => 'Marked',
    'not_marked' => 'Not marked',
    'totals_link' => 'Totals',
    'print_link' => 'Print register',
    'no_classes' => 'No classes to mark',
    'no_classes_help' => 'You mark the registers of classes you are class teacher of or teach.',

    'status' => [
        'present' => 'Present',
        'absent' => 'Absent',
        'late' => 'Late',
        'excused' => 'Excused',
    ],
    'letter' => [
        'present' => 'P',
        'absent' => 'A',
        'late' => 'L',
        'excused' => 'E',
    ],

    'register_title' => ':class register',
    'mark' => 'Mark',
    'day' => 'Day',
    'previous_day' => 'Previous school day',
    'next_day' => 'Next school day',
    'all_present' => 'Everyone present',
    'all_present_short' => 'All present',
    'save' => 'Save register',
    'save_changes' => 'Save changes',
    'saved' => ':class saved: :present present, :absent absent, :late late, :excused excused.',
    'marked_by' => 'Marked by :name, :time.',
    'no_learners' => 'This class has no learners yet.',
    'bad_status' => 'Choose P, A, L or E.',
    'scan_link' => 'Have a paper register? Scan it instead',
    'changes_title' => 'Changes',
    'change_line' => ':learner: :from → :to, by :name, :time',

    'days' => [
        'future' => "That day hasn't come yet.",
        'weekend' => 'There is no register on weekends.',
        'other_year' => 'This class is for :year: pick a day in :year.',
        'holiday' => "Schools are on holiday, so there's no register today.",
        'outside_term' => "That day is outside this term's dates.",
        'half_term' => 'That day is in the half-term break.',
        'bad_date' => 'Pick a day.',
    ],

    'summary_title' => ':class totals',
    'period' => 'Period',
    'periods' => [
        'week' => 'This week',
        'month' => 'This month',
        'term' => 'This term',
    ],
    'rate' => 'Attendance',
    'days_marked' => 'Days marked',
    'days_open' => '{1} 1 school day not marked|[2,*] :count school days not marked',
    'by_day' => 'By day',
    'day_line' => ':present present, :absent absent, :late late, :excused excused',
    'by_learner' => 'By learner',
    'streak' => 'Absent :count days in a row',
    'rate_help' => 'Attendance counts present and late learners, out of the days marked.',

    'print' => [
        'title' => ':class register, :month',
        'class_teacher' => 'Class teacher: :name',
        'adm' => 'Adm.',
        'name' => 'Name',
        'print' => 'Print',
        'export' => 'Download (CSV)',
        'total_present' => 'Present',
        'total_absent' => 'Absent',
        'no_days' => 'No school days in this month.',
        'key' => 'P present · A absent · L late · E excused · blank: not marked',
    ],
];
