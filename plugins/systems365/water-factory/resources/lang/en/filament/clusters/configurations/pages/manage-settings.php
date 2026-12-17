<?php

return [
    'navigation' => [
        'title' => 'Settings',
    ],

    'title'      => 'Water factory settings',
    'subheading' => 'Settings for :company. The workspace is switched on and off per company.',
    'no-company' => 'Select a company first: water factory settings are kept per company.',

    'sections' => [
        'status' => 'Status',
    ],

    'fields' => [
        'lot-prefix'  => 'Lot prefix',
        'shift-names' => 'Shift names',
        'checklist'   => 'QC checks',
    ],

    'status' => [
        'enabled'  => 'The water factory workspace is on for this company',
        'disabled' => 'The water factory workspace is off for this company',
    ],

    'actions' => [
        'defaults' => [
            'label'        => 'Save factory defaults',
            'notification' => 'Factory defaults saved',
        ],

        'enable' => [
            'label'        => 'Switch water factory on',
            'heading'      => 'Switch the water factory workspace on for this company?',
            'description'  => 'Setup and the factory screens become available to users of this company who have the matching permissions.',
            'notification' => 'Water factory switched on',
        ],

        'disable' => [
            'label'        => 'Switch water factory off',
            'heading'      => 'Switch the water factory workspace off for this company?',
            'description'  => 'The workspace is hidden. Existing products and stock are kept, and switching it on again restores access.',
            'notification' => 'Water factory switched off',
        ],
    ],
];
