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

    'flow' => [
        'section'     => 'How this factory works',
        'description' => 'Choose a set-up, then change any part. Switching a part off only hides it; nothing is deleted.',
        'preset'      => 'Set-up',
        'presets'     => [
            'standard' => 'Standard: deliveries with quality check',
            'gate'     => 'Gate sales (Blue Water style)',
            'custom'   => 'Own mix',
        ],
        'preset-descriptions' => [
            'standard' => 'Our trucks deliver orders, and every batch waits for a quality release.',
            'gate'     => 'Drivers buy and load at the gate. Materials, baggers, security money and the day close are counted. Own trucks stay on.',
        ],
        'parts' => [
            'gate_sales'           => 'Gate sales and loading',
            'truck_deliveries'     => 'Deliveries by our trucks',
            'bagger_register'      => 'Bagger register',
            'material_check'       => 'Material issue and bag check',
            'security_collections' => 'Security collections',
            'day_close'            => 'Day close with floor count',
        ],
        'on'      => 'On',
        'off'     => 'Off',
        'actions' => [
            'preset' => [
                'label'        => 'Choose a set-up',
                'heading'      => 'Choose how this factory works',
                'description'  => 'The parts are filled from the set-up. Standard also turns the quality hold on for the sachet product; Gate sales turns it off.',
                'notification' => 'Set-up saved',
            ],
            'parts' => [
                'label'        => 'Change parts',
                'notification' => 'Parts saved',
            ],
        ],
    ],

    'business-type' => 'Sachet water',
];
