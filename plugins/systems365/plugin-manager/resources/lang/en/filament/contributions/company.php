<?php

return [
    'modules' => [
        'title'       => 'Plugins',
        'description' => 'Which installed plugins this company is entitled to. The same grants are managed from the Companies action on the Plugins page; enforcement is applied per plugin as it is rolled out.',
    ],

    'list' => [
        'modules' => 'Modules',
        'count'   => ':count of :total',
    ],

    'page' => [
        'heading'            => 'Modules',
        'description'        => 'Switch a module on or off for this company only. A module that another one needs stays on.',
        'change'             => 'Change modules',
        'change-description' => 'Tick the modules this company may use.',
        'saved'              => 'Modules saved',
        'switch-on'          => 'Now available: :modules. Each stays off until it is switched on in its own Settings page while working in this company.',
        'on'                 => 'Switched on',
        'off'                => 'Switched off',
        'none'               => 'None',
        'card-title'         => ':count of :total switched on',
        'card-cta'           => 'Change modules',
    ],
];
