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
        'telematics-api-version'            => 'Toleo la API ya PILOT',
        'telematics-api-version-helper'     => 'Akaunti za PILOT zimetumia v2 hadi sasa. Chagua v3 tu kama PILOT imekupa ruhusa ya v3.',
        'telematics-pilot-link'             => 'Kiungo cha PILOT',
        'telematics-pilot-link-helper'      => 'Anwani unayofungua kuingia PILOT, kwa mfano https://pilot-gps.africa. Seva za PILOT pekee zinakubaliwa.',
        'telematics-account'                => 'Akaunti',
        'telematics-token'                  => 'Tokeni ya ufikiaji',
        'telematics-token-helper'           => 'Unda tokeni kwenye Wialon yenye ruhusa ya kutazama na kufuatilia moja kwa moja tu, ikiwezekana kwa mtumiaji tofauti. Usitoe kamwe tokeni yenye ruhusa kamili.',
        'telematics-plate-field'            => 'Sehemu ya namba ya gari',
        'telematics-plate-field-helper'     => 'Jina la sehemu ya wasifu wa Wialon yenye namba ya usajili. Acha wazi kwa registration_plate.',
        'telematics-allow-http'             => 'Ruhusu HTTP isiyosimbwa',
        'telematics-allow-http-helper'      => 'Tahadhari: bila HTTPS jina la akaunti na msimbo wa kuingia husafiri bila kusimbwa. Washa tu kama jukwaa halijibu kwa HTTPS.',
        'telematics-last-run'               => 'Usawazishaji wa mwisho wa GPS',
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
            'label'        => 'Sawazisha sasa',
            'heading'      => 'Kuleta magari na maeneo kutoka jukwaa la GPS?',
            'description'  => 'Magari yaliyo kwenye jukwaa yanaundwa au kusasishwa katika magari ya kampuni hii, na maeneo yao ya mwisho yanahifadhiwa. Gari lililotoka jukwaani na halipo tena linazimwa, halifutwi kamwe. Magari yaliyoingizwa kwa mkono hayaguswi.',
            'notification' => ':created yameundwa, :updated yamesasishwa, :skipped yamerukwa, :missing hayapo tena kwenye jukwaa (yameachwa kama yalivyo), maeneo :positions yamehifadhiwa.',
            'error'        => 'Usawazishaji wa GPS umeshindwa',
        ],
    ],

    'notifications' => [
        'saved'              => 'Mipangilio imehifadhiwa',
        'connection-failed'  => 'Haijahifadhiwa: muunganisho wa GPS haukupita jaribio',
        'connection-refused' => 'Jukwaa limekataa kuingia. Hakiki akaunti na nenosiri.',
    ],

    'last-run' => [
        'never'   => 'Bado haijasawazishwa',
        'running' => 'Inaendelea tangu :time',
        'done'    => 'Imekamilika :time',
        'failed'  => 'Imeshindwa :time: :message',
    ],
];
