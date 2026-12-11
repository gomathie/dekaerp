<?php

return [
    'tabs' => [
        'overview' => 'Overview',
        'details'  => 'Details',
        'billing'  => 'Plan and billing',
        'modules'  => 'Modules',
        'people'   => 'Users and logins',
        'money'    => 'Money',
        'branches' => 'Branches',
    ],
    'chips' => [
        'active'          => 'Active',
        'inactive'        => 'Inactive',
        'commercial'      => 'Commercial',
        'test'            => 'Test',
        'seats-unlimited' => ':used seats used · no limit',
        'seats'           => ':used of :limit seats used',
    ],
    'cards' => [
        'users' => [
            'heading'   => 'Users and logins',
            'title'     => ':users users, :admins administrators',
            'body'      => ':names administer this company.',
            'body-none' => 'No administrator yet.',
            'cta'       => 'Manage users',
        ],
        'setup' => [
            'heading'       => 'Setup',
            'cta'           => 'Fix this',
            'administrator' => [
                'title' => 'No administrator yet',
                'body'  => 'Nobody can sign in to run this company. Add an administrator.',
            ],
            'logo' => [
                'title' => 'Logo missing',
                'body'  => 'Invoices and orders print without a logo until one is added.',
            ],
            'ready' => [
                'title' => 'Ready',
                'body'  => 'An administrator can sign in and documents carry the logo.',
            ],
        ],
    ],
    'money' => [
        'title'     => 'Currencies',
        'default'   => 'Default currency',
        'permitted' => 'Currencies on documents',
    ],
];
