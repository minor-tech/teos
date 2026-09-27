<?php

// lang/en/sba.php

return [
    'title' => 'SBA tracker',
    'back' => '← SBA tracker',
    'link' => 'SBA tracker: what\'s due',
    'intro' => 'KNEC\'s SBA dates for your classes, and where each one stands.',
    'empty' => 'No KNEC SBA dates for your classes this year',
    'empty_help' => 'When KNEC publishes SBA dates for the grades and learning areas you teach, they appear here.',
    'filter_label' => 'Show',
    'filter_all' => 'All (:count)',
    'filter_status' => ':status (:count)',
    'filter_grade' => 'Grade',
    'all_grades' => 'All grades',
    'none_in_filter' => 'Nothing with this status.',

    'status' => [
        'not_open' => 'Not open yet',
        'open' => 'Open: administer and score',
        'scoring' => 'Scores in TEOS',
        'uploaded' => 'Uploaded to KNEC',
        'overdue' => 'Overdue',
    ],

    'steps' => [
        'open' => 'Tools open',
        'score' => 'Score',
        'in_teos' => 'In TEOS',
        'uploaded' => 'Uploaded',
    ],

    'whole_class' => 'Whole class',
    'source' => ':citation, p.:page',
    'source_no_page' => ':citation',
    'variants' => 'For: :variants',
    'opens_on' => 'Tools open on :date',
    'opens_in' => '{0} Tools open today|{1} Tools open tomorrow|[2,*] Tools open in :count days',
    'upload_by' => 'Upload scores by :date',
    'upload_in' => '{0} Last day to upload: today|{1} 1 day left to upload|[2,*] :count days left to upload',
    'upload_late' => '{1} 1 day past the last upload date|[2,*] :count days past the last upload date',
    'uploaded_on' => 'Uploaded to KNEC on :date',
    'scored' => ':scored of :total learners scored',

    'next' => [
        'not_open' => 'Nothing to do yet. On :date the tools appear on the KNEC CBA portal.',
        'open' => 'The tools are on the KNEC CBA portal. Your headteacher downloads them with the school login, in PDF or digital format. Then give the assessment and record the scores in TEOS.',
        'scoring' => 'Record the remaining scores, then key them into the KNEC CBA portal and mark it uploaded here.',
        'scoring_done' => 'Every learner is scored. Key the scores into the KNEC CBA portal, then mark it uploaded here.',
        'uploaded' => 'Done. Keep the records and evidence from the assessment.',
        'overdue' => 'The last upload date has passed. Upload to the KNEC CBA portal as soon as you can, then mark it here.',
    ],

    'portal' => 'KNEC CBA portal',
    'portal_note' => 'Headteachers log in with the school credentials (circular KNEC/GEN/TD/CIR/CBA/2024/001, sections 2.0 and 4.0).',
    'open_card' => 'Open',
    'score_now' => 'Record scores',
    'create_assessment' => 'Create the SBA assessment',
    'new_assessment' => 'New SBA assessment',

    'unmatched' => '{1} KNEC names 1 learning area we couldn\'t match to yours.|[2,*] KNEC names :count learning areas we couldn\'t match to yours.',
    'unmatched_action' => 'Link them',

    'years_label' => 'Which year',
    'this_year' => 'This year (:year)',
    'past_years' => 'Past years (:count)',
    'history_title' => 'Earlier KNEC schedules',
    'history_intro' => 'From past circulars, for your grades. Closed.',

    'detail' => [
        'assessments' => 'SBA assessment in TEOS',
        'no_assessment' => 'No SBA assessment is linked yet. Create one here, or link one you already have.',
        'link_existing' => 'Or link an SBA assessment you already have',
        'link' => 'Link',
        'unlink' => 'Unlink',
        'missing_title' => 'Learners still missing a score',
        'none_missing' => 'Every learner has a score.',
        'all_missing' => 'Every learner, until the SBA assessment is in TEOS.',
        'evidence' => 'Evidence',
        'evidence_help' => 'The circular asks schools to keep records and evidence. Add photos of learners\' work or scored sheets.',
        'evidence_open' => 'Photos of work (:count)',
        'knec_name' => 'KNEC calls it ":name".',
    ],

    'keying' => [
        'title' => 'SBA scores: :class · :area',
        'open' => 'Keying sheet (print)',
        'export' => 'Download CSV',
        'name' => 'Learner',
        'keyed' => 'Keyed ✓',
        'absent' => 'ABS',
        'legend' => 'Marks as "mark/out of", then the level: 4 EE Exceeding Expectation, 3 ME Meeting Expectation, 2 AE Approaching Expectation, 1 BE Below Expectation (KNEC CBA Framework, section 5.2.3). ABS = absent; blank = no score yet.',
        'legend_plain' => 'Marks as "mark/out of" and the level (EE, ME, AE, BE); ABS = absent; blank = no score yet.',
        'placeholder' => 'PLACEHOLDER layout: learners in admission-number order. It will follow the KNEC portal screens once they are checked.',
    ],

    'upload' => [
        'title' => 'KNEC CBA portal',
        'date' => 'Date keyed into the KNEC portal',
        'mark' => 'Mark as uploaded to KNEC',
        'saved' => 'Marked as uploaded to KNEC.',
        'done_on' => 'Uploaded to KNEC on :date.',
        'undo' => 'Not uploaded after all',
        'removed' => 'No longer marked as uploaded.',
        'badge' => 'Uploaded to KNEC',
    ],

    'linking' => [
        'saved' => 'Linked to the KNEC schedule.',
        'removed' => 'No longer linked.',
        'not_this' => 'That assessment isn\'t an SBA assessment of this class and learning area.',
        'creating_for' => 'For KNEC: :tool, :level (upload by :date).',
    ],

    'links' => [
        'title' => 'Match KNEC\'s learning areas',
        'intro' => 'KNEC\'s schedule names these learning areas. Which of your school\'s is each one? You answer once for the whole school.',
        'none' => 'Every learning area KNEC names for your grades is matched.',
        'choose' => 'Choose…',
        'not_taught' => 'We don\'t teach this',
        'save' => 'Save',
        'saved' => '{0} Nothing to save.|{1} 1 learning area matched.|[2,*] :count learning areas matched.',
        'invalid' => 'Choose one of your school\'s learning areas for that grade.',
        'grade_name' => ':grade: ":name"',
    ],

    'evidence' => [
        'title' => 'Evidence: :name',
        'intro' => 'Photos of learners\' work or scored sheets, kept as the circular asks. Only teachers who record results for this assessment see them; they are never shared outside your school.',
        'add' => 'Add photos',
        'photos' => 'Photos',
        'learner' => 'Whose work (optional)',
        'whole_class' => 'Several learners / the class',
        'caption' => 'Note (optional)',
        'upload' => 'Upload',
        'added' => '{1} 1 photo added.|[2,*] :count photos added.',
        'deleted' => 'Photo deleted.',
        'delete' => 'Delete',
        'none' => 'No evidence yet',
        'none_help' => 'Take photos of the work or the scored sheets.',
        'need_photos' => 'Choose at least one photo.',
        'not_in_class' => 'Choose a learner from this class.',
        'too_many' => 'An assessment can keep up to :max photos.',
        'count' => '{0} No photos yet|{1} 1 photo|[2,*] :count photos, up to :max',
        'back' => '← Back',
    ],

    'reminder' => [
        'opens' => ':subject: KNEC SBA tools open today (:tool)',
        'due' => '{0} :subject: last day to upload SBA scores to KNEC is today|{1} :subject: 1 day left to upload SBA scores to KNEC|[2,*] :subject: :count days left to upload SBA scores to KNEC',
        'missing' => '{0} Every learner is scored.|{1} 1 learner still missing a score.|[2,*] :count learners still missing a score.',
    ],
];
