<?php

return [
    'navigation' => [
        'title' => 'Uhifadhi wa magari',
    ],
    'empty' => [
        'heading'     => 'Bado hakuna uhifadhi wa magari',
        'description' => 'Hifadhi gari na litaonekana hapa.',
    ],
    'table' => [
        'vehicle'       => 'Gari',
        'requester'     => 'Aliyeomba',
        'driver'        => 'Dereva',
        'driver-needed' => 'Anahitaji dereva',
        'starts-at'     => 'Kuanzia',
        'ends-at'       => 'Hadi',
        'purpose'       => 'Madhumuni',
        'state'         => 'Hali',
        'distance'      => 'Umbali',
        'damage'        => 'Uharibifu',
    ],
    'notices' => [
        'requested' => [
            'title' => 'Uhifadhi wa gari wa kukagua',
            'body'  => ':requester anaomba :vehicle kuanzia :from hadi :until.',
        ],
        'approved' => [
            'title' => 'Uhifadhi wa gari umeidhinishwa',
            'body'  => 'Uhifadhi wako wa :vehicle kuanzia :from hadi :until umeidhinishwa.',
        ],
        'refused' => [
            'title' => 'Uhifadhi wa gari umekataliwa',
            'body'  => 'Uhifadhi wako wa :vehicle kuanzia :from hadi :until umekataliwa.',
        ],
        'cancelled' => [
            'title' => 'Uhifadhi wa gari umeghairiwa',
            'body'  => 'Uhifadhi wako wa :vehicle kuanzia :from hadi :until umeghairiwa.',
        ],
        'no-show' => [
            'title' => 'Uhifadhi wa gari haukutumika',
            'body'  => 'Uhifadhi wako wa :vehicle kuanzia :from haukuchukuliwa na umeachiliwa.',
        ],
        'late' => [
            'title' => 'Gari halijarudishwa kwa wakati',
            'body'  => ':vehicle, lililohifadhiwa na :requester hadi :until, halijarudishwa.',
        ],
        'rescheduled' => [
            'title' => 'Uhifadhi wa gari umehamishwa',
            'body'  => 'Uhifadhi wako wa :vehicle sasa ni kuanzia :from hadi :until.',
        ],
        'damaged' => [
            'title' => 'Uharibifu wa gari umeripotiwa',
            'body'  => ':requester ameripoti uharibifu wa :vehicle wakati wa kurudisha.',
        ],
        'driver-assigned' => [
            'title' => 'Dereva amepangiwa uhifadhi wa gari',
            'body'  => 'Utamwendesha :requester kwa :vehicle kuanzia :from hadi :until.',
        ],
    ],
    'form' => [
        'fields' => [
            'starts-at'           => 'Kuanzia',
            'ends-at'             => 'Hadi',
            'purpose'             => 'Madhumuni',
            'destination'         => 'Mahali pa kwenda',
            'reason'              => 'Sababu',
            'needs-driver'        => 'Nahitaji dereva',
            'needs-driver-helper' => 'Acha bila kuwasha ukiwa utaendesha. Unahitaji leseni halali; kampuni ikiwa na rekodi za madereva, yako itakaguliwa.',
            'passengers'          => 'Abiria',
            'vehicle'             => 'Gari',
            'vehicle-helper'      => 'Yanaonyeshwa magari yaliyo wazi kwa kipindi chote tu.',
            'vehicle-none'        => 'Chagua tarehe kwanza. Kama hakuna gari linaloonyeshwa, hakuna lililo wazi kwa kipindi hicho.',
        ],
    ],
    'create' => [
        'title'    => 'Hifadhi gari',
        'sent'     => 'Ombi limetumwa. Utaarifiwa uamuzi ukifanywa.',
        'approved' => 'Uhifadhi umeidhinishwa.',
    ],
    'tabs' => [
        'mine'   => 'Uhifadhi wangu',
        'review' => 'Ya kukagua',
        'all'    => 'Uhifadhi wote',
    ],
    'actions' => [
        'approve' => [
            'label'         => 'Idhinisha',
            'heading'       => 'Idhinisha uhifadhi huu',
            'note'          => 'Ujumbe kwa aliyeomba (si lazima)',
            'driver'        => 'Dereva',
            'driver-helper' => 'Si lazima. Wanaoonyeshwa ni madereva walio huru kwa muda wote wa uhifadhi.',
            'done'          => 'Uhifadhi umeidhinishwa.',
        ],
        'change-driver' => [
            'label'   => 'Badilisha dereva',
            'heading' => 'Badilisha dereva',
            'helper'  => 'Acha wazi kuondoa dereva. Madereva walio huru kwa muda wote wa nafasi tu ndio wanaoonyeshwa.',
            'done'    => 'Dereva amesasishwa.',
        ],
        'refuse' => [
            'label'   => 'Kataa',
            'heading' => 'Kataa uhifadhi huu',
            'reason'  => 'Sababu (inatumwa kwa aliyeomba)',
            'done'    => 'Uhifadhi umekataliwa.',
        ],
        'cancel' => [
            'label'   => 'Ghairi uhifadhi',
            'heading' => 'Ghairi uhifadhi huu',
            'reason'  => 'Sababu (inatumwa kwa aliyeomba)',
            'done'    => 'Uhifadhi umeghairiwa.',
        ],
        'pick-up' => [
            'label'   => 'Chukua',
            'heading' => 'Chukua gari',
            'done'    => 'Gari limechukuliwa.',
        ],
        'return' => [
            'label'   => 'Rudisha',
            'heading' => 'Rudisha gari',
            'damage'  => 'Kuna kitu kimeharibika?',
            'note'    => 'Maelezo (yanahitajika kukiwa na uharibifu)',
            'done'    => 'Gari limerudishwa.',
        ],
        'odometer' => 'Odomita',
        'photos'   => 'Picha',
        'fuel'     => 'Kiwango cha mafuta',
    ],
    'vehicle' => [
        'book' => 'Hifadhi gari hili',
        'tab'  => 'Uhifadhi',
    ],
    'maintenance' => [
        'name' => 'Uharibifu ulioripotiwa wakati wa kurudisha :vehicle',
    ],
    'mail' => [
        'open' => 'Fungua uhifadhi wa magari',
    ],
    'calendar' => [
        'title' => 'Kalenda',
        'list'  => 'Orodha',
        'moved' => 'Uhifadhi umehamishwa.',
    ],
];
