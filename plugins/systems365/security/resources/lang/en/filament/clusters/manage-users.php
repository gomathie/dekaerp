<?php

return [
    'breadcrumb' => 'User settings',
    'title'      => 'User settings',
    'group'      => 'General',

    'navigation' => [
        'label' => 'Manage Users',
    ],

    'form' => [
        'enable-user-invitation' => [
            'label'       => 'Enable User Invitation',
            'helper-text' => 'Allow users to invite other users to the application.',
        ],

        'enable-reset-password' => [
            'label'       => 'Enable Reset Password',
            'helper-text' => 'Allow users to reset their password.',
        ],

        'default-role' => [
            'label'       => 'Default Role',
            'helper-text' => 'The default role assigned to new users.',
        ],
        'company-admin-business-role' => [
            'label'       => 'Company Administrator Business Role',
            'helper-text' => 'Given to every new company administrator alongside Company Admin, so they can run their company. Platform roles are not offered.',
        ],

        'default-company' => [
            'label'       => 'Default Company',
            'helper-text' => 'The default company assigned to new users.',
        ],
    ],
];
