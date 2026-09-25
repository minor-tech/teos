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
        'waiting_title' => 'Waiting for approval',
        'waiting' => 'Your request to join :school is waiting for the school admin to approve it. You can use TEOS once they do.',
        'waiting_short' => 'Your school admin has not approved you yet.',
        'declined_title' => 'Your request was not approved',
        'declined' => 'The school admin of :school did not approve your request: :reason',
        'choose_another' => 'Choose another school',
        'choose_title' => 'Choose another school',
        'choose_confirm' => 'Choose :school',
        'requested' => 'Request sent. The school admin will approve you.',
        'joined' => 'You have joined :school.',
        'waiting_badge' => 'Waiting for approval',
        'console_title' => 'Waiting to join',
        'console_help' => "The school's admin approves these.",
        'admin_card' => '{1} 1 teacher is asking to join your school|[2,*] :count teachers are asking to join your school',
        'approved_card' => "You've been approved to join :school.",
        'requests_title' => 'Teachers asking to join',
        'no_requests' => 'Nobody is waiting.',
        'asked' => 'Asked :when',
        'tsc' => 'TSC :number',
        'call' => 'Call',
        'approve' => 'Approve',
        'decline' => 'Decline',
        'reason' => 'Reason (the teacher will see this)',
        'reason_required' => 'Please give a reason.',
        'approved' => ':name can now use TEOS at your school.',
        'declined' => 'Request declined.',
        'not_pending' => 'This request has already been decided.',

        'status' => [
            'pending' => 'Waiting',
            'approved' => 'Approved',
            'declined' => 'Declined',
        ],
    ],
];
