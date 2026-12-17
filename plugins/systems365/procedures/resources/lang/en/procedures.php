<?php

return [
    'navigation' => [
        'title' => 'Procedures',
    ],

    'resources' => [
        'procedure' => [
            'label'        => 'Procedure',
            'plural-label' => 'Procedures',
        ],

        'track' => [
            'label'        => 'Training track',
            'plural-label' => 'Training tracks',
        ],
    ],

    'exceptions' => [
        'not-enabled' => 'Procedures are not part of company #:company\'s plan.',
    ],

    'writer' => [
        'not-allowed'           => 'You may not edit procedures in this company.',
        'folder-not-found'      => 'Choose a folder of this company.',
        'procedure-not-found'   => 'This procedure no longer exists.',
        'owner-not-member'      => 'The owner must be an active member of this company.',
        'product-not-allowed'   => 'Choose products of this company only.',
        'step-not-found'        => 'This step does not belong to this procedure.',
        'photo-not-stored'      => 'Upload this photo again: it was not stored for this company.',
    ],

    'publisher' => [
        'not-allowed'   => 'You may not publish procedures in this company.',
        'archived'      => 'An archived procedure cannot be published.',
        'no-steps'      => 'Add at least one step before publishing.',
        'note-too-long' => 'The note may be at most :max characters.',
    ],

    'versions' => [
        'not-found' => 'This version no longer exists.',
        'immutable' => 'A published version is never changed.',
    ],

    'files' => [
        'path-not-stored' => 'This file was not stored by DEKA. Upload it again.',
    ],

    'folders' => [
        'parent-not-in-space' => 'Choose a parent folder in the same space.',
        'parent-loop'         => 'A folder cannot be placed inside itself.',
    ],
];
