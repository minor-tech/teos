<?php

// lang/en/admin.php

return [
    'nav' => [
        'home' => 'Home',
        'schools' => 'Schools',
    ],

    'home' => [
        'title' => 'Console',
        'attention' => 'Needs your attention',
        'pending_claims' => '{0} No claims waiting|{1} 1 claim waiting for approval|[2,*] :count claims waiting for approval',
        'claims_coming' => 'Approving claims arrives in the next update.',
        'new_schools_title' => 'New schools this week',
        'no_new_schools' => 'No new schools this week.',
        'this_week' => 'This week',
        'new_teachers' => '{0} No new teachers|{1} 1 new teacher|[2,*] :count new teachers',
        'new_schools' => '{0} No new schools|{1} 1 new school|[2,*] :count new schools',
        'all_schools' => 'All schools',
    ],

    'schools' => [
        'title' => 'Schools',
        'search' => 'Search by name',
        'county' => 'County',
        'any_county' => 'All counties',
        'status' => 'Status',
        'any_status' => 'All statuses',
        'filter' => 'Show',
        'none' => 'No schools match.',
        'teachers' => '{0} No teachers|{1} 1 teacher|[2,*] :count teachers',
        'pending_claims' => '{1} 1 claim waiting|[2,*] :count claims waiting',

        'facts' => 'Details',
        'sub_county' => 'Sub-county',
        'type' => 'Type',
        'knec_code' => 'KNEC code',
        'plan' => 'Plan',
        'added_by' => 'Added by',
        'added_on' => 'Added on',
        'unknown' => '—',

        'setup' => 'Setup',
        'has_admin' => 'Has a school admin',
        'no_admin' => 'No school admin yet',
        'setup_more' => 'Classes and learners appear here once Sprint 0.5 adds them.',

        'teachers_title' => 'Teachers',
        'no_teachers' => 'No teachers yet.',
        'inactive' => 'Deactivated',
        'last_sign_in' => 'Last sign-in: :when',
        'never_signed_in' => 'Never signed in',

        'claims_title' => 'Claims',
        'no_claims' => 'No claims.',
        'claim_line' => ':name (:position) · :status · :when',

        'status_title' => 'Status',
        'suspend' => 'Suspend school',
        'unsuspend' => 'Unsuspend school',
        'suspend_title' => 'Suspend :school?',
        'suspend_warning' => '{0} It has no active teachers.|{1} Its 1 active teacher will be signed out and can\'t sign in until you unsuspend it.|[2,*] Its :count active teachers will be signed out and can\'t sign in until you unsuspend it.',
        'reason' => 'Reason',
        'reason_help' => 'Saved in the audit log. For example: duplicate of another school.',
        'reason_required' => 'Please give a reason.',
        'suspend_confirm' => 'Yes, suspend',
        'back' => 'Back',
        'suspended' => ':school is suspended.',
        'unsuspended' => ':school is active again.',

        'plan_title' => 'Plan',
        'plan_save' => 'Save plan',
        'plan_changed' => 'Plan saved.',
    ],
];
