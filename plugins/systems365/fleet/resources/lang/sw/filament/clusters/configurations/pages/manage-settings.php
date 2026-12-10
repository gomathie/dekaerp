<?php

return [
    'navigation' => [
        'title' => 'Mipangilio',
    ],

    'title'      => 'Mipangilio ya magari',
    'subheading' => 'Mipangilio ya :company. Magari huwashwa na kuzimwa kwa kila kampuni.',
    'no-company' => 'Chagua kampuni kwanza: mipangilio ya magari ni ya kila kampuni.',

    'sections' => [
        'status'                   => 'Hali',
        'integrations'             => 'Ufuatiliaji wa GPS',
        'integrations-description' => 'Unganisha jukwaa lako la ufuatiliaji wa GPS ili kuleta magari yako na mahali yalipo mwisho.',
    ],

    'status' => [
        'enabled'  => 'Magari yamewashwa kwa kampuni hii',
        'disabled' => 'Magari yamezimwa kwa kampuni hii',
    ],

    'fields' => [
        'telematics-provider'        => 'Jukwaa la GPS',
        'telematics-provider-helper' => 'Jukwaa la ufuatiliaji wa GPS linalotumiwa na kampuni hii. Acha wazi kama haitumii.',
        'telematics-server'          => 'URL ya seva',
        'telematics-server-helper'   => 'Anwani ya jukwaa lako la GPS.',
        'telematics-node'            => 'Nodi',
        'telematics-node-helper'     => 'PILOT pekee. Acha 1 isipokuwa akaunti yako inatumia nodi nyingine.',
        'telematics-username'        => 'Jina la mtumiaji',
        'telematics-password'        => 'Nenosiri',
    ],

    'actions' => [
        'save' => 'Hifadhi',

        'enable' => [
            'label'        => 'Washa magari',
            'heading'      => 'Washa magari kwa kampuni hii?',
            'description'  => 'Magari na madereva yanapatikana kwa watumiaji wa kampuni hii wenye ruhusa za Magari.',
            'notification' => 'Magari yamewashwa',
        ],

        'disable' => [
            'label'        => 'Zima magari',
            'heading'      => 'Zima magari kwa kampuni hii?',
            'description'  => 'Magari yanafichwa na hakuna gari wala dereva mpya anayeweza kuongezwa. Data inahifadhiwa, na kuwasha tena kunarudisha ufikiaji.',
            'notification' => 'Magari yamezimwa',
        ],

        'telematics-sync' => [
            'label'        => 'Sawazisha magari ya PILOT',
            'heading'      => 'Leta magari kutoka PILOT?',
            'description'  => 'Magari yaliyopatikana PILOT yanaundwa au kusasishwa katika magari ya kampuni hii. Magari yasiyo PILOT hayaguswi.',
            'notification' => ':created yameundwa, :updated yamesasishwa, :skipped yamerukwa.',
            'error'        => 'Usawazishaji wa PILOT umeshindwa',
        ],
    ],

    'notifications' => [
        'saved' => 'Mipangilio imehifadhiwa',
    ],
];
