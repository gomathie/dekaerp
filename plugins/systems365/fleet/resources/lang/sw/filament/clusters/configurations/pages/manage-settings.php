<?php

return [
    'navigation' => [
        'title' => 'Mipangilio',
    ],

    'title'      => 'Mipangilio ya magari',
    'subheading' => 'Mipangilio ya :company. Magari huwashwa na kuzimwa kwa kila kampuni.',
    'no-company' => 'Chagua kampuni kwanza: mipangilio ya magari ni ya kila kampuni.',

    'sections' => [
        'bookings'                 => 'Uhifadhi',
        'status'                   => 'Hali',
        'integrations'             => 'Ufuatiliaji wa GPS',
        'integrations-description' => 'Unganisha jukwaa lako la ufuatiliaji wa GPS ili kuleta magari yako na mahali yalipo mwisho.',
    ],

    'status' => [
        'enabled'  => 'Magari yamewashwa kwa kampuni hii',
        'disabled' => 'Magari yamezimwa kwa kampuni hii',
    ],

    'fields' => [
        'booking-auto-approve-hours'        => 'Idhinisha papo hapo hadi (saa)',
        'booking-auto-approve-hours-helper' => 'Acha tupu ili kila uhifadhi upelekwe kwa mwidhinishaji. Uhifadhi wa gari maalum wa muda huu au mfupi zaidi unaidhinishwa papo hapo.',
        'booking-max-hours'                 => 'Uhifadhi mrefu zaidi (saa)',
        'booking-max-hours-helper'          => 'Acha tupu kwa bila kikomo.',
        'booking-no-show-minutes'           => 'Haukutumika baada ya (dakika)',
        'booking-no-show-minutes-helper'    => 'Uhifadhi usiochukuliwa muda huu baada ya kuanza unaachiliwa.',
        'booking-sms'                       => 'SMS za uhifadhi',
        'booking-sms-helper'                => 'Hutumwa tu kupitia mtoa huduma wa SMS wa kampuni yenyewe (ukurasa wa kampuni › Barua pepe na SMS), kwa namba ya simu kwenye rekodi ya mfanyakazi.',
        'telematics-provider'               => 'Jukwaa la GPS',
        'telematics-provider-helper'        => 'Jukwaa la ufuatiliaji wa GPS linalotumiwa na kampuni hii. Acha wazi kama haitumii.',
        'telematics-server'                 => 'URL ya seva',
        'telematics-server-helper'          => 'Anwani ya jukwaa lako la GPS.',
        'telematics-node'                   => 'Nodi',
        'telematics-node-helper'            => 'PILOT pekee. Acha 1 isipokuwa akaunti yako inatumia nodi nyingine.',
        'telematics-username'               => 'Jina la mtumiaji',
        'telematics-password'               => 'Nenosiri',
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
