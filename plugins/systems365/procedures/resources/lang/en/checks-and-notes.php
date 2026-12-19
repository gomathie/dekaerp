<?php

return [
    'note-state' => [
        'open'      => 'Open',
        'used'      => 'Added to the steps',
        'dismissed' => 'Dismissed',
    ],

    'checks' => [
        'mark'             => 'Mark as still correct',
        'mark-heading'     => 'Is this procedure still correct?',
        'mark-description' => 'The next check is counted from today.',
        'marked'           => 'Marked as still correct.',
        'not-allowed'      => 'Only the owner or an editor may mark this procedure as checked.',
        'not-published'    => 'Only a published procedure can be checked.',
        'checked-by'       => 'Checked by :name on :date',
        'checked-on'       => 'Checked on :date',
    ],

    'notes' => [
        'add'             => 'Add a note',
        'add-heading'     => 'Add a note to this step',
        'add-description' => 'Tell the editors what you learnt doing it. They decide whether it goes into the steps.',
        'send'            => 'Send note',
        'body'            => 'What should the editors know?',
        'photo'           => 'Photo (optional)',
        'sent'            => 'Thank you. The editors will see your note.',
        'not-allowed'     => 'You may not add notes to this procedure.',
        'archived'        => 'This procedure is archived and no longer takes notes.',
        'not-editor'      => 'Only an editor of this company may handle field notes.',
        'not-found'       => 'This note no longer exists.',
        'already-handled' => 'This note was already handled.',
        'body-length'     => 'Write a note of at most :max characters.',
        'too-many'        => 'You have added many notes in the last hour. Try again later.',
        'title'           => 'Field notes (:count)',
        'someone'         => 'Someone',
        'on-step'         => 'On step :step',
        'on-procedure'    => 'On the procedure',
        'view-photo'      => 'View photo',
        'use'             => 'Add to the steps',
        'dismiss'         => 'Dismiss',
        'dismiss-heading' => 'Dismiss this note?',
        'dismissed'       => 'Note dismissed.',
    ],

    'overview' => [
        'label'             => 'Procedures',
        'overdue'           => 'Checks overdue',
        'due-soon'          => 'Checks due this week',
        'notes'             => 'Field notes to review',
        'attention-overdue' => '{1} :count procedure overdue for a check|[0,*] :count procedures overdue for a check',
        'attention-notes'   => '{1} :count field note to review|[0,*] :count field notes to review',
    ],

    'review' => [
        'title'   => 'To review',
        'overdue' => 'Check overdue',
        'notes'   => '{1} :count field note|[0,*] :count field notes',
    ],
];
