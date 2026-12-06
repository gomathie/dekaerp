<?php

return [
    'navigation' => [
        'title' => 'Kategoria',
        'group' => 'Bidhaa',
    ],

    'form' => [
        'sections' => [
            'inventory' => [
                'title' => 'Bidhaa ghalani',

                'fieldsets' => [
                    'logistics' => [
                        'title' => 'Lojistiki',

                        'fields' => [
                            'routes' => 'Njia',
                        ],
                    ],
                ],
            ],
        ],
    ],

    'infolist' => [
        'sections' => [
            'inventory' => [
                'title' => 'Bidhaa ghalani',

                'subsections' => [
                    'logistics' => [
                        'title' => 'Lojistiki',

                        'entries' => [
                            'routes'     => 'Njia za ghala',
                            'route_name' => 'Jina la njia',
                        ],
                    ],
                ],
            ],
        ],
    ],

    'costing' => [
        'title'       => 'Gharama',
        'cost-method' => 'Njia ya kukokotoa gharama',
        'inherited'   => 'Sawa na kundi kuu (wastani wa gharama kama hakuna)',
        'help'        => 'Hutumika kampuni inapothamini hisa kila bidhaa zinaposogea. Mabadiliko yanaanza kwenye usogezaji unaofuata: hisa iliyopo inakuwa kundi la kwanza kwa wastani wa gharama wa sasa.',

        'methods' => [
            'average' => 'Wastani wa gharama',
            'fifo'    => 'Kinachoingia kwanza hutoka kwanza (FIFO)',
        ],
    ],
];
