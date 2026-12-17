<?php

return [
    'navigation' => [
        'title' => 'Uzalishaji wa zamu',
    ],
    'form' => [
        'fields' => [
            'produced-on'      => 'Tarehe',
            'shift-name'       => 'Zamu',
            'work-center'      => 'Mstari',
            'product'          => 'Bidhaa',
            'good-bags'        => 'Mifuko mizuri',
            'rejected-sachets' => 'Vifuko vilivyokataliwa',
            'film-used'        => 'Filamu iliyotumika (kg)',
            'film-lot'         => 'Kundi la filamu',
            'packing-used'     => 'Mifuko ya kufungia',
            'labels-used'      => 'Lebo zilizotumika',
            'downtime-minutes' => 'Kusimama (dakika)',
            'downtime-reason'  => 'Sababu ya kusimama',
            'notes'            => 'Maelezo',
            'state'            => 'Hali',
            'lot'              => 'Kundi',
            'order'            => 'Agizo la utengenezaji',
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
        'sections' => [
            'shift' => 'Zamu',
        ],
    ],
    'actions' => [
        'submit' => [
            'label'        => 'Wasilisha',
            'notification' => 'Zamu imewasilishwa. Kundi limesubiri ukaguzi wa ubora.',
        ],
        'reverse' => [
            'label'        => 'Batilisha',
            'reason'       => 'Sababu',
            'notification' => 'Zamu imebatilishwa',
        ],
    ],
];
