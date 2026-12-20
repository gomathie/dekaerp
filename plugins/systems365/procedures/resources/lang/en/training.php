<?php

return [
    'navigation' => 'Tracks',
    'new'        => 'New track',

    'form' => [
        'name'               => 'Name',
        'description'        => 'What this track is for',
        'procedures'         => 'Procedures, in order',
        'procedures-help'    => 'Published procedures only. Drag to change the order.',
        'procedure'          => 'Procedure',
        'add-procedure'      => 'Add a procedure',
        'roles'              => 'Roles',
        'roles-help'         => 'Everyone in this company with one of these roles.',
        'users'              => 'People',
    ],

    'table' => [
        'name'       => 'Track',
        'procedures' => 'Procedures',
        'people'     => 'Assigned',
        'empty'      => 'No tracks yet.',
    ],

    'team' => [
        'title'       => 'Team progress',
        'person'      => 'Person',
        'progress'    => ':done of :total',
        'started'     => 'Started :date',
        'not-started' => 'Not started',
        'no-access'   => 'No access to procedures',
        'nobody'      => 'Nobody is assigned yet.',
    ],

    'library' => [
        'your-training' => 'Your training',
        'team-training' => 'Team training',
        'progress'      => ':done of :total read',
        'next'          => 'Next: :title',
        'finished'      => 'Finished',
        'people'        => '{1} :count person|[0,*] :count people',
        'manage'        => 'Manage tracks',
    ],

    'read' => [
        'confirm'     => 'I have read this',
        'confirmed'   => 'Thank you. Your read is recorded.',
        'already'     => 'You have read this version.',
    ],

    'saved'   => 'Track saved.',
    'deleted' => 'Track deleted.',

    'dropped-title' => 'Some people or roles were left out',
    'dropped'       => 'These can no longer be assigned here: :names. Save the track to remove them.',

    'errors' => [
        'not-allowed'         => 'You may not manage training tracks in this company.',
        'track-not-found'     => 'This track no longer exists.',
        'name'                => 'Give the track a name of at most 255 characters.',
        'description'         => 'Keep the description to 2000 characters.',
        'too-many'            => 'That is too many for one track.',
        'procedure-not-found' => 'Choose published procedures of this company only.',
        'role-not-found'      => 'Choose roles held in this company only.',
        'user-not-member'     => 'Choose active members of this company only.',
        'not-in-track'        => 'This procedure is not in one of your tracks.',
        'changed'             => 'This procedure changed while you were reading. Read it again, then confirm.',
    ],
];
