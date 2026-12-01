<?php

return [
    'navigation'      => 'Ripoti',
    'export-complete' => 'Uhamishaji wa mauzo uko tayari: safu :count.',

    'analysis' => [
        'title'      => 'Uchambuzi wa mauzo',
        'subheading' => 'Oda zilizothibitishwa na ankara zisizo na oda, kwa sarafu ya kampuni. Panga kwa mteja, muuzaji au mwezi kuona jumla.',
        'export'     => 'Hamisha kwenda Excel',
        'sum'        => 'Jumla',
        'columns'    => [
            'reference'   => 'Oda',
            'date'        => 'Tarehe',
            'customer'    => 'Mteja',
            'salesperson' => 'Muuzaji',
            'untaxed'     => 'Bila kodi',
            'total'       => 'Jumla',
        ],
        'groups' => [
            'customer'    => 'Mteja',
            'salesperson' => 'Muuzaji',
            'month'       => 'Mwezi',
        ],
        'filters' => [
            'from'  => 'Kuanzia',
            'until' => 'Hadi',
        ],
    ],

    'by-product' => [
        'title'      => 'Mauzo kwa bidhaa',
        'subheading' => 'Mistari ya oda zilizothibitishwa na ya ankara zisizo na oda, kwa sarafu ya kampuni. Panga kwa bidhaa au kategoria kuona idadi na jumla.',
        'export'     => 'Hamisha kwenda Excel',
        'sum'        => 'Jumla',
        'columns'    => [
            'product'    => 'Bidhaa',
            'category'   => 'Kategoria',
            'order'      => 'Oda au ankara',
            'date'       => 'Tarehe',
            'customer'   => 'Mteja',
            'sku'        => 'Nambari ya bidhaa',
            'country'    => 'Nchi',
            'unit-price' => 'Bei ya kipimo',
            'quantity'   => 'Idadi',
            'untaxed'    => 'Bila kodi',
            'none'       => 'Hakuna bidhaa',
        ],
        'groups' => [
            'month'    => 'Mwezi',
            'product'  => 'Bidhaa',
            'category' => 'Kategoria',
        ],
        'stock' => [
            'heading'     => 'Hisa na mwezi ujao',
            'description' => 'Kwa kila bidhaa iliyouzwa katika mwonekano huu: ngapi ziliuzwa, ngapi zipo kwenye hisa sasa, na wastani wa mauzo kwa mwezi katika miezi mitatu kamili iliyopita kama makadirio ya mwezi ujao.',
            'product'     => 'Bidhaa',
            'sold'        => 'Zilizouzwa',
            'on-hand'     => 'Kwenye hisa',
            'average'     => 'Wastani wa mwezi (miezi 3 iliyopita)',
        ],
        'filters' => [
            'from'  => 'Kuanzia',
            'until' => 'Hadi',
        ],
    ],
];
