<?php

// lang/en/schools.php

return [
    'status' => [
        'teacher_mode' => 'Teacher mode',
        'claimed' => 'Claimed',
        'suspended' => 'Suspended',
    ],

    'type' => [
        'public' => 'Public',
        'private' => 'Private',
    ],

    'plan' => [
        'none' => 'No school plan',
        'school' => 'School plan',
    ],

    'claim' => [
        'title' => 'Manage :school on TEOS',
        'intro' => 'Ask to become the school admin. We will check your request, usually by calling you, before approving it. Nothing changes until then.',
        'position_label' => 'Your position at the school',
        'position_placeholder' => 'Choose your position',
        'note' => 'Note (optional)',
        'note_help' => 'Anything that helps us check, e.g. the best time to call you.',
        'submit' => 'Send request',
        'sent' => 'Request sent. We will contact you before approving it.',
        'cancel' => 'Cancel request',
        'cancelled' => 'Your request has been cancelled.',
        'already_pending' => 'You already have a request waiting for approval.',
        'not_available' => 'This school can no longer be claimed.',
        'not_pending' => 'This request is no longer waiting for approval.',
        'invite_card' => 'Do you run this school? Ask to manage it on TEOS.',
        'invite_action' => 'Ask to manage this school',
        'pending_card' => 'Your request to manage :school is waiting for approval.',
        'approved_card' => "You're now the school admin of :school.",
        'rejected_card' => 'Your request to manage :school was not approved: :reason',

        'position' => [
            'principal' => 'Principal',
            'deputy_principal' => 'Deputy principal',
            'other_staff' => 'Other staff',
        ],

        'status' => [
            'pending' => 'Waiting for approval',
            'approved' => 'Approved',
            'rejected' => 'Rejected',
            'cancelled' => 'Cancelled',
        ],
    ],

    'join' => [
        'unconfirmed_notice' => "Your school admin hasn't confirmed you yet. You can work, but you'll only see your own classes and learners.",
        'removed_notice' => 'The school admin of :school removed you: :reason. You are now working on your own; you can join your school again when it is sorted out.',
        'join_title' => 'Join your school',
        'join_intro' => 'Find your school. Your own work comes with you.',
        'choose_confirm' => 'Join :school',
        'joined' => 'You have joined :school. Your work came with you.',
        'joined_unconfirmed' => 'You have joined :school. Until the school admin confirms you, you only see your own work.',
        'waiting_badge' => 'Not confirmed yet',
        'console_title' => 'Not confirmed yet',
        'console_help' => "The school's admin confirms these teachers.",
        'admin_card' => '{1} 1 new teacher to confirm|[2,*] :count new teachers to confirm',
        'approved_card' => "You've been confirmed at :school.",
        'requests_title' => 'New teachers to confirm',
        'no_requests' => 'Nobody to confirm.',
        'asked' => 'Joined :when',
        'tsc' => 'TSC :number',
        'call' => 'Call',
        'approve' => 'Confirm',
        'decline' => 'Remove from this school',
        'reason' => 'Reason (the teacher will see this)',
        'reason_required' => 'Please give a reason.',
        'approved' => ':name is confirmed and can now see the school\'s shared work.',
        'declined' => 'Teacher removed. They now work on their own.',
        'not_pending' => 'This has already been decided.',

        'status' => [
            'pending' => 'Not confirmed yet',
            'approved' => 'Confirmed',
            'declined' => 'Removed',
        ],
    ],

    'workspace' => [
        'name' => ":name's classes",
        'card' => "You're working on your own. When you're ready, join your school; your work comes with you.",
        'join_action' => 'Join your school',
    ],
];
