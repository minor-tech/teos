<?php

// lang/en/sba_tools.php

return [
    'methods' => [
        'bands' => 'Level bands',
        'checklist' => 'Checklist',
        'points' => 'Points',
    ],
    'statuses' => [
        'draft' => 'Draft',
        'published' => 'Published',
    ],
    'in_use' => 'Teachers are already scoring with this tool, so it can’t be changed.',

    'where' => [
        'tool' => 'Whole tool',
        'score_sheet' => 'Score sheet',
        'part' => 'Part :number (:title)',
        'task' => 'Task :number',
        'criterion' => 'Criterion :number',
    ],

    // The checker only reports: the document or the reading may be wrong, and the super admin decides.
    'checks' => [
        'no_parts' => 'No parts were read from the tool.',
        'parts_sum' => 'The parts add up to :sum marks, but the tool’s total is :total.',
        'part_sum' => 'The tasks add up to :sum marks, but the part is worth :marks.',
        'task_sum' => 'The criteria add up to :sum marks, but the task is worth :marks.',
        'task_no_criteria' => 'This task has no criteria to score.',
        'group_size' => 'The group size reads from :min to :max members.',
        'criterion_max' => 'This criterion has no maximum mark.',
        'criterion_number_repeated' => 'Criterion number :number is used more than once.',
        'criterion_numbers_gap' => 'Criterion numbers :numbers are missing from the sequence.',
        'bands_missing' => 'This criterion has no level bands.',
        'band_descriptor_missing' => 'The :level band has no descriptor.',
        'checklist_empty' => 'This checklist has no skills.',
        'checklist_sum' => 'The checklist’s skills add up to :sum marks, but the criterion is worth :max.',
        'item_number_repeated' => 'Skill number :number appears more than once in the checklist.',
        'points_empty' => 'No point values were read for this criterion.',
        'points_max' => 'The highest point value is :highest, but the criterion is worth :max.',
        'points_repeated' => 'A point value appears more than once.',
        'bands_unknown_level' => 'Unknown level “:level” in the bands.',
        'bands_level_repeated' => 'The :level band appears more than once.',
        'bands_level_missing' => 'The bands have no :levels.',
        'bands_reversed' => 'The :level band runs from :min to :max.',
        'bands_top' => 'The :level band ends at :top, but the criterion is worth :max.',
        'bands_overlap' => 'The :upper and :lower bands overlap.',
        'bands_gap' => 'Between :lower and :upper, marks :from to :to belong to no level.',
        'bands_bottom' => 'The :level band starts at :min.',
        'ranges_missing' => 'No range table turns totals into levels.',
        'ranges_unknown_level' => 'Unknown level “:level” in the range table.',
        'ranges_level_repeated' => 'The range table lists :level more than once.',
        'ranges_level_missing' => 'The range table has no :levels.',
        'ranges_reversed' => 'The :level range runs from :min to :max.',
        'ranges_top' => 'The :level range ends at :top, but the total is :max.',
        'ranges_overlap' => 'The :upper and :lower ranges overlap.',
        'ranges_gap' => 'Between :lower and :upper, totals :from to :to have no level.',
        'ranges_bottom' => 'The range table starts at :min, so lower totals have no level.',
        'sheet_unknown_column' => 'The score sheet has a column :number that no criterion has.',
        'sheet_max' => 'Column :number is out of :sheet on the score sheet, but the criterion is worth :max.',
        'sheet_missing_columns' => 'The score sheet has no column for criteria :numbers.',
        'sheet_sum' => 'The score sheet’s columns add up to :sum, but the total is :total.',
    ],

    'errors' => [
        'title' => 'Give the tool’s title.',
        'learning_area' => 'Give the learning area.',
        'grades' => 'Choose the grade the tool is for.',
        'year' => 'Give the year the tool is for.',
        'total_marks' => 'Give the tool’s total marks.',
        'no_criteria' => 'The tool has no criteria to score.',
        'criterion_numbers' => 'Every criterion needs its own number (1, 2, 3…).',
    ],

    'score' => [
        'choose_level' => 'Choose a level.',
        'no_band' => 'This criterion has no :level band.',
        'choose_mark' => 'Choose a mark from :min to :max for :level.',
        'outside_band' => ':marks isn’t in the :level band (:min to :max).',
        'unknown_item' => 'That skill isn’t on the checklist.',
        'choose_points' => 'Choose one of the descriptors.',
    ],
];
