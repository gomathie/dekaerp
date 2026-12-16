<?php

return [
    'title'           => 'Activity log',
    'navigation'      => 'Activity log',
    'group'           => 'General',
    'system'          => 'System',
    'by-support'      => ':name (by DEKA support: :support)',
    'export'          => 'Export',
    'export-complete' => 'Your activity log export is ready: :count rows.',

    'columns' => [
        'when'    => 'When',
        'who'     => 'Who',
        'record'  => 'Record',
        'action'  => 'Action',
        'changes' => 'Changes',
    ],

    'filters' => [
        'record-type' => 'Record type',
        'from'        => 'From',
        'until'       => 'Until',
    ],

    'events' => [
        'created'                        => 'Created',
        'updated'                        => 'Changed',
        'deleted'                        => 'Deleted',
        'soft_deleted'                   => 'Archived',
        'hard_deleted'                   => 'Deleted',
        'restored'                       => 'Restored',
        'reset'                          => 'Reset to draft',
        'cancelled'                      => 'Cancelled',
        'security-impersonation_started' => 'Support sign-in started',
        'security-impersonation_ended'   => 'Support sign-in ended',
        'impersonation'                  => 'Support sign-ins',
    ],

    'impersonation-endings' => [
        'ended'   => 'Ended by the administrator',
        'expired' => 'Time ran out (60 minutes)',
        'invalid' => 'Ended: access no longer allowed',
        'logout'  => 'Ended at sign-out',
    ],
];
