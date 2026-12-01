<?php

return [
    'common' => [
        'product'         => 'Bidhaa',
        'category'        => 'Kundi',
        'warehouse'       => 'Ghala',
        'on-hand'         => 'Zilizopo',
        'value'           => 'Thamani kwa gharama',
        'unit-cost'       => 'Gharama ya kipimo',
        'total'           => 'Jumla',
        'export'          => 'Hamisha',
        'export-complete' => 'Uhamishaji wa safu :count uko tayari.',
    ],

    'by-warehouse' => [
        'title'      => 'Hisa kwa ghala',
        'subheading' => 'Kila ghala lina nini sasa, kilichohifadhiwa kwa maagizo, na kilicho huru.',

        'columns' => [
            'reserved'  => 'Zimehifadhiwa',
            'available' => 'Zinapatikana',
        ],
    ],

    'ageing' => [
        'title'      => 'Umri wa hisa',
        'subheading' => 'Hisa zimekaa hapa kwa muda gani, tangu zilipowasili.',

        'columns' => [
            'age-0-30'    => 'Siku 0–30',
            'age-31-60'   => 'Siku 31–60',
            'age-61-90'   => 'Siku 61–90',
            'age-over-90' => 'Zaidi ya siku 90',
            'oldest'      => 'Za zamani zaidi tangu',
        ],
    ],

    'slow-movers' => [
        'title'        => 'Bidhaa zinazosonga polepole',
        'subheading'   => 'Bidhaa zilizopo ambazo hazijatoka kwa mteja au uzalishaji katika kipindi kilichochaguliwa.',
        'never'        => 'Kamwe',
        'period'       => 'Hazijasonga kwa siku :days',
        'period-field' => 'Kipindi',

        'columns' => [
            'last-out' => 'Ilitoka mara ya mwisho',
        ],
    ],

    'forecast' => [
        'title'      => 'Utabiri wa hisa',
        'subheading' => 'Zilizopo, pamoja na mapokezi yanayokuja, kutoa uwasilishaji unaosubiri.',
        'short-only' => 'Upungufu tu',

        'columns' => [
            'incoming' => 'Zinazoingia',
            'outgoing' => 'Zinazotoka',
            'forecast' => 'Utabiri',
        ],
    ],
];
