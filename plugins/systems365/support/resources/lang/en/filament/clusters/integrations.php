<?php

return [
    'group'      => 'General',
    'title'      => 'Integrations',
    'subheading' => 'Connections to outside services that every company uses. Only a Super Admin sees this page.',
    'none'       => 'No integrations are available yet.',

    'errors' => [
        'not-allowed' => 'Only an active Super Admin can change integrations.',
    ],

    'companies' => [
        'title'        => 'Company connections',
        'description'  => 'Each outside service client companies have connected, and the companies using it. Read-only.',
        'empty'        => 'No company has connected an outside service yet.',
        'count'        => '{1} :count company|[2,*] :count companies',
        'changed-in'   => 'Changed in :place',
        'company-page' => 'Company page › Email and SMS',
        'columns'      => [
            'company'  => 'Company',
            'provider' => 'Provider',
            'status'   => 'Status',
            'checked'  => 'Last checked',
        ],
        'statuses' => [
            'working' => 'Working',
            'failing' => 'Failing',
            'waiting' => 'Waiting',
            'off'     => 'Off',
        ],
        'services' => [
            'email' => 'Email server',
            'sms'   => 'SMS',
        ],
    ],
];
