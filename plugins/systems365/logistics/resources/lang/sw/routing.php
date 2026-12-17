<?php

return [
    'relation' => [
        'title'   => 'Vituo',
        'columns' => [
            'sequence' => 'Mpangilio',
            'type'     => 'Aina',
            'shipment' => 'Usafirishaji',
            'place'    => 'Mahali',
            'distance' => 'Umbali (km)',
            'eta'      => 'Muda wa kufika unaotarajiwa',
            'locked'   => 'Imefungwa',
            'state'    => 'Hali',
        ],
    ],

    'actions' => [
        'planRoute' => [
            'label'        => 'Panga umbali',
            'heading'      => 'Panga umbali na muda wa kufika',
            'description'  => 'Huuliza seva ya njia umbali na muda wa kuendesha kati ya vituo, kwa mpangilio wao wa sasa.',
            'notification' => 'Umbali na muda wa kufika umepangwa.',
        ],
        'optimiseRoute' => [
            'label'        => 'Pendekeza mpangilio wa vituo',
            'heading'      => 'Pendekeza mpangilio mfupi zaidi',
            'description'  => 'Hupanga upya vituo visivyofungwa wala kutembelewa, kila uchukuaji ukibaki kabla ya uwasilishaji wake, kisha hupanga umbali.',
            'notification' => 'Vituo vimepangwa upya na kupangiwa umbali.',
        ],
        'moveUp' => [
            'label'        => 'Panda juu',
            'notification' => 'Kituo kimepandishwa juu.',
        ],
        'moveDown' => [
            'label'        => 'Shuka chini',
            'notification' => 'Kituo kimeshushwa chini.',
        ],
        'lock' => [
            'label'        => 'Funga',
            'notification' => 'Kituo kimefungwa mahali pake.',
        ],
        'unlock' => [
            'label'        => 'Fungua',
            'notification' => 'Kituo kimefunguliwa.',
        ],
        'editLeg' => [
            'label'         => 'Umbali na mahali',
            'distance'      => 'Umbali kutoka kituo kilichotangulia (km)',
            'distance-help' => 'Huingizwa kwa mkono. Umbali uliopangwa wa safari ni jumla ya vituo vyake.',
            'latitude'      => 'Latitudo',
            'longitude'     => 'Longitudo',
            'notification'  => 'Kituo kimehifadhiwa.',
        ],
    ],

    'refused' => 'Haikuwezekana kufanya hivi',

    'fields' => [
        'planned-distance' => 'Umbali uliopangwa (km)',
        'planned-duration' => 'Muda wa kuendesha uliopangwa (dakika)',
        'routing-source'   => 'Imepangwa na',
    ],

    'settings' => [
        'section'               => 'Upangaji wa njia',
        'description'           => 'Vituo vinaweza kupangwa na kupimwa kwa mkono kila wakati. Seva ya njia huongeza umbali uliopangwa, muda wa kufika na mpangilio wa vituo unaopendekezwa.',
        'provider'              => 'Upangaji wa njia',
        'osrm-url'              => 'Anwani ya seva ya njia',
        'osrm-url-help'         => 'Anwani ya HTTPS ya seva yako ya OSRM. Iache tupu kutumia seva ya jukwaa, ikiwa ipo.',
        'platform-server'       => 'Seva ya njia ya jukwaa inatumika.',
        'geoapify-key'          => 'Ufunguo wa API wa Geoapify',
        'geoapify-key-help'     => 'Unda ufunguo kwenye geoapify.com. Huhifadhiwa kwa usimbaji fiche na hauonyeshwi tena. Iache tupu kubaki na ufunguo uliohifadhiwa.',
        'geoapify-key-saved'    => 'Ufunguo umehifadhiwa. Andika mpya kuubadilisha.',
        'geoapify-platform-key' => 'Ufunguo wa Geoapify wa jukwaa unatumika.',
        'geoapify-mode'         => 'Aina ya gari kwa njia',
        'geoapify-modes'        => [
            'drive'                 => 'Gari dogo au vani',
            'light_truck'           => 'Lori jepesi (tani 3.5)',
            'medium_truck'          => 'Lori la kati (tani 7.5)',
            'truck'                 => 'Lori (tani 22)',
            'heavy_truck'           => 'Lori zito (tani 40)',
            'long_truck'            => 'Lori refu (m 34)',
            'truck_dangerous_goods' => 'Lori la mizigo hatari',
        ],
    ],

    'refusals' => [
        'no-neighbour'            => 'Hakuna kituo cha kubadilishana nacho upande huo.',
        'stop-locked'             => 'Kituo kilichofungwa hakiwezi kuhamishwa. Kifungue kwanza.',
        'stop-visited'            => 'Kituo kilichokwisha tembelewa hakiwezi kuhamishwa.',
        'delivery-before-pickup'  => 'Uwasilishaji hauwezi kuja kabla ya uchukuaji wa usafirishaji huo huo.',
        'negative-distance'       => 'Umbali hauwezi kuwa hasi.',
        'bad-coordinates'         => 'Weka latitudo na longitudo, ndani ya viwango vyake halali.',
        'manual-cannot-plan'      => 'Kampuni hii hupanga njia kwa mkono. Chagua kwanza seva ya njia katika mipangilio ya Usafirishaji.',
        'too-few-stops'           => 'Safari inahitaji angalau vituo viwili ili kupanga njia.',
        'missing-coordinates'     => 'Vituo hivi bado havina mahali: :stops.',
        'locked-order-impossible' => 'Vituo vilivyofungwa haviachi mpangilio wowote unaoweka kila uchukuaji kabla ya uwasilishaji wake.',
        'not-on-trip'             => 'Kituo hicho hakiko kwenye safari yoyote.',
        'trip-closed'             => 'Njia ya safari iliyokamilika au iliyoghairiwa haiwezi kubadilika.',
        'provider-unreachable'    => 'Seva ya njia haikuweza kufikiwa. Jaribu tena baadaye.',
        'provider-failed'         => 'Seva ya njia haikuweza kupanga njia hii.',
        'too-many-stops'          => 'Seva ya njia hupanga vituo :max kwa wakati mmoja zaidi.',
        'url-not-https'           => 'Anwani ya seva ya njia lazima ianze na https://.',
        'url-has-credentials'     => 'Anwani ya seva ya njia haiwezi kuwa na jina la mtumiaji au nenosiri.',
        'url-demo-server'         => 'Seva ya umma ya maonyesho ya OSRM si ya matumizi halisi. Tumia seva yako mwenyewe.',
        'url-not-public'          => 'Anwani ya seva ya njia lazima iwe anwani ya umma ya mtandao.',
        'osrm-needs-url'          => 'Weka anwani ya seva ya njia.',
        'geoapify-needs-key'      => 'Weka ufunguo wa API wa Geoapify.',
        'geoapify-key-format'     => 'Ufunguo wa API wa Geoapify una herufi, tarakimu, vistari na mistari ya chini tu.',
        'geoapify-test-failed'    => 'Ufunguo haukuweza kukaguliwa na Geoapify, kwa hiyo hakuna kilichohifadhiwa. :reason',
        'geoapify-key-refused'    => 'Geoapify imekataa ufunguo wa API. Kagua ufunguo na mpango wako wa Geoapify.',
    ],

    'integration' => [
        'title'              => 'Geoapify (kupanga njia)',
        'description'        => 'Ufunguo wa Geoapify wa DEKA, unaotumiwa na kila kampuni inayopanga njia kwa Geoapify bila ufunguo wake.',
        'status'             => 'Ufunguo',
        'status-saved'       => 'Umehifadhiwa hapa',
        'status-environment' => 'Kutoka mazingira ya seva',
        'status-none'        => 'Haujawekwa',
        'tested-at'          => 'Ilikaguliwa mwisho',
        'key'                => 'Ufunguo wa API wa Geoapify',
        'key-help'           => 'Ufunguo hukaguliwa kwa ombi moja kwa Geoapify kabla ya kuhifadhiwa. Huhifadhiwa kwa usimbaji fiche na hauonyeshwi tena.',
        'saved'              => 'Ufunguo wa Geoapify umekaguliwa na kuhifadhiwa',
        'removed'            => 'Ufunguo wa Geoapify umeondolewa',

        'actions' => [
            'set'                => 'Weka ufunguo',
            'remove'             => 'Ondoa ufunguo',
            'remove-description' => 'Kampuni zisizo na ufunguo wake zitatumia ufunguo wa mazingira ya seva, au kupanga kwa mkono ikiwa haupo.',
        ],
    ],
];
