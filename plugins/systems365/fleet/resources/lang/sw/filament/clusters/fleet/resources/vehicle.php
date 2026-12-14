<?php

return [
    'navigation' => [
        'title' => 'Magari',
    ],

    'form' => [
        'fields' => [
            'registration-no'              => 'Namba ya usajili',
            'name'                         => 'Jina',
            'company'                      => 'Kampuni',
            'vehicle-type'                 => 'Aina ya gari',
            'ownership'                    => 'Umiliki',
            'carrier'                      => 'Msafirishaji',
            'default-driver'               => 'Dereva chaguo-msingi',
            'equipment'                    => 'Kifaa cha matengenezo',
            'telematics-device-ref'        => 'Marejeleo ya kifaa cha telematiki',
            'telematics-agent-id'          => 'Kitambulisho cha wakala wa telematiki',
            'telematics-agent-id-helper'   => 'Kitambulisho cha jukwaa la telematiki kwa gari hili, ambacho si IMEI ya kifaa. PILOT hukiita kitambulisho cha wakala.',
            'capacity-kg'                  => 'Uwezo wa uzito',
            'capacity-m3'                  => 'Uwezo wa ujazo',
            'is-active'                    => 'Hai',
            'is-bookable'                  => 'Inaweza kuhifadhiwa',
            'is-bookable-helper'           => 'Wafanyakazi wanaweza kuomba gari hili katika Hifadhi gari. Magari kutoka jukwaa la GPS huanza bila alama.',
        ],
    ],

    'table' => [
        'columns' => [
            'registration-no'       => 'Usajili',
            'name'                  => 'Jina',
            'ownership'             => 'Umiliki',
            'vehicle-type'          => 'Aina',
            'carrier'               => 'Msafirishaji',
            'capacity-kg'           => 'Uwezo',
            'telematics-device-ref' => 'Telematiki',
            'telematics-agent-id'   => 'Wakala wa telematiki',
            'company'               => 'Kampuni',
            'is-active'             => 'Hai',
            'is-bookable'           => 'Inaweza kuhifadhiwa',
        ],

        'filters' => [
            'ownership'    => 'Umiliki',
            'vehicle-type' => 'Aina ya gari',
        ],
    ],

    'infolist' => [
        'sections' => [
            'general'      => 'Gari',
            'capacity'     => 'Uwezo',
            'integrations' => 'Miunganisho',
        ],
    ],

    'actions' => [
        'import-maintenance-equipment' => [
            'label' => 'Ingiza kutoka vifaa vya matengenezo',

            'fields' => [
                'equipment' => 'Vifaa',
            ],

            'notification' => [
                'title' => 'Uingizaji wa vifaa vya matengenezo umekamilika',
                'body'  => 'Vimeundwa :created, vimerukwa :skipped.',
            ],
        ],
    ],

    'downtime' => [
        'section'            => 'Upatikanaji',
        'road-status'        => 'Hali',
        'on-the-road'        => 'Linafanya kazi',
        'off-the-road-since' => 'Halifanyi kazi tangu :date (:reason)',
        'recent-periods'     => 'Vipindi vya karibuni vya kutofanya kazi',
        'no-periods'         => 'Halijawahi kurekodiwa nje ya kazi',
        'starts-at'          => 'Kuanzia',
        'ends-at'            => 'Hadi',
        'still-off'          => 'Bado halifanyi kazi',
        'reason'             => 'Sababu',
        'notes'              => 'Maelezo',
        'actions'            => [
            'off-the-road' => [
                'label'        => 'Nje ya kazi',
                'heading'      => 'Toa gari hili kazini',
                'description'  => 'Rekodi lini na kwa nini gari liliacha kutumika. Linahesabiwa dhidi ya upatikanaji hadi lirudi kazini.',
                'fields'       => [
                    'starts-at' => 'Nje ya kazi tangu',
                    'reason'    => 'Sababu',
                    'notes'     => 'Maelezo',
                ],

                'notification' => 'Gari limewekwa nje ya kazi',
            ],

            'back-in-service' => [
                'label'        => 'Rudisha kazini',
                'heading'      => 'Rudisha gari hili kazini',
                'fields'       => [
                    'ends-at' => 'Limerudi kazini',
                ],

                'notification' => 'Gari limerudi kazini',
            ],
        ],
    ],
];
