<?php

return [
    'saved'      => 'Zamu imehifadhiwa.',
    'navigation' => [
        'title' => 'Uzalishaji wa zamu',
    ],
    'form' => [
        'fields' => [
            'produced-on'       => 'Tarehe',
            'shift-name'        => 'Zamu',
            'work-center'       => 'Mstari',
            'product'           => 'Bidhaa',
            'good-bags'         => 'Mifuko mizuri',
            'rejected-sachets'  => 'Vifuko vilivyokataliwa',
            'film-used'         => 'Filamu iliyotumika (kg)',
            'film-lot'          => 'Kundi la filamu',
            'packing-used'      => 'Mifuko ya kufungia',
            'packaging-waste'   => 'Mifuko ya nje iliyoharibika',
            'from-register'     => 'Hujazwa kutoka daftari la wafungaji.',
            'labels-used'       => 'Lebo zilizotumika',
            'downtime-minutes'  => 'Kusimama (dakika)',
            'downtime-reason'   => 'Sababu ya kusimama',
            'notes'             => 'Maelezo',
            'state'             => 'Hali',
            'started-by'        => 'Ilianzishwa na',
            'started-at'        => 'Ilianzishwa saa',
            'lot'               => 'Kundi',
            'order'             => 'Agizo la utengenezaji',
        ],
    ],
    'table' => [
        'columns' => [
            'produced-on' => 'Tarehe',
            'shift-name'  => 'Zamu',
            'product'     => 'Bidhaa',
            'good-bags'   => 'Mifuko mizuri',
            'lot'         => 'Kundi',
            'state'       => 'Hali',
        ],
    ],
    'infolist' => [
        'materials' => [
            'issued'   => 'Mifuko iliyotolewa',
            'expected' => 'Mifuko inayotarajiwa kurudi',
            'check'    => 'Ukaguzi wa mwisho wa mifuko',
            'none'     => 'Bado hakuna ukaguzi wa mifuko',
            'variance' => 'Tofauti',
        ],
        'sections' => [
            'materials' => 'Malighafi na ukaguzi wa mifuko',
            'shift'     => 'Zamu',
        ],
    ],
    'actions' => [
        'issue-materials' => [
            'label'        => 'Toa malighafi',
            'heading'      => 'Toa malighafi',
            'description'  => 'Huhamisha roli za filamu na mifuko ya nje kutoka stoo hadi sakafu ya uzalishaji.',
            'bags'         => 'Mifuko ya nje',
            'rolls'        => 'Roli za filamu',
            'notification' => 'Malighafi zimetolewa',
        ],
        'return-materials' => [
            'label'          => 'Pokea mifuko iliyorudishwa',
            'heading'        => 'Hesabu mifuko iliyorudi',
            'description'    => 'Mifuko inayotarajiwa kurudi: :expected',
            'bags'           => 'Mifuko iliyohesabiwa ikirudi',
            'rolls'          => 'Roli za filamu zisizotumika zilizorudishwa',
            'notification'   => 'Urejeshaji umerekodiwa. Tofauti ya mifuko: :variance',
            'notification-0' => 'Urejeshaji umerekodiwa. Mifuko inalingana.',
        ],
        'submit' => [
            'label'              => 'Wasilisha',
            'notification'       => 'Zamu imewasilishwa. Kundi limesubiri ukaguzi wa ubora.',
            'notification-ready' => 'Zamu imewasilishwa. Mifuko iko tayari kuuzwa.',
            'film-beyond-issued' => 'Zamu hii imetumia kg :kg za filamu zaidi ya zilizotolewa. Kagua filamu iliyotumika, au iandike kwenye ukaguzi wa mifuko. Uwasilishe hata hivyo?',
        ],
        'reverse' => [
            'label'        => 'Batilisha',
            'reason'       => 'Sababu',
            'notification' => 'Zamu imebatilishwa',
        ],
    ],
    'register' => [
        'title'  => 'Daftari la wafungaji',
        'fields' => [
            'bagger'          => 'Mfungaji',
            'assigned'        => 'Mifuko aliyopewa',
            'unused-returned' => 'Mifuko isiyotumika iliyorudishwa',
            'finished'        => 'Imekamilika',
            'exchanged'       => 'Mifuko iliyoharibika iliyobadilishwa',
            'exchanged-help'  => 'Kwa taarifa tu: hesabu ya mifuko iliyoharibika ya zamu ndiyo inayotumika.',
        ],
        'exchanges-warning' => 'Mifuko iliyobadilishwa inazidi hesabu ya iliyoharibika ya zamu. Kagua mojawapo.',
        'actions'           => [
            'add' => 'Ongeza mfungaji',
        ],
    ],
];
