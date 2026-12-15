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
        'average'    => 'Wastani',
        'columns'    => [
            'product'        => 'Bidhaa',
            'category'       => 'Kategoria',
            'order'          => 'Oda au ankara',
            'date'           => 'Tarehe',
            'customer'       => 'Mteja',
            'sku'            => 'Nambari ya bidhaa',
            'country'        => 'Nchi',
            'unit-price'     => 'Bei ya kipimo',
            'quantity'       => 'Idadi',
            'untaxed'        => 'Bila kodi',
            'cost'           => 'Gharama',
            'gross-margin'   => 'Faida ghafi',
            'margin-percent' => 'Faida %',
            'none'           => 'Hakuna bidhaa',
        ],
        'groups' => [
            'month'    => 'Mwezi',
            'product'  => 'Bidhaa',
            'category' => 'Kategoria',
        ],
        'stock' => [
            'heading'     => 'Hisa na mwezi ujao',
            'description' => 'Kwa kila bidhaa iliyouzwa katika mwonekano huu: ngapi ziliuzwa, ngapi zipo kwenye hisa, makadirio yanayopendekezwa kwa mwezi ujao (wastani wa mwezi wa miezi mitatu kamili iliyopita, umezungushwa juu) na makadirio yako mwenyewe ukiyaweka.',
            'product'     => 'Bidhaa',
            'sold'        => 'Zilizouzwa',
            'on-hand'     => 'Kwenye hisa',
            'suggested'   => 'Yanayopendekezwa (mwezi ujao)',
            'forecast'    => 'Makadirio yako (mwezi ujao)',
        ],
        'forecast' => [
            'action'     => 'Weka makadirio',
            'product'    => 'Bidhaa',
            'month'      => 'Mwezi',
            'quantity'   => 'Kiasi kinachokadiriwa',
            'saved'      => 'Makadirio yamehifadhiwa',
            'invalid'    => 'Chagua mwezi huu au mmoja wa miezi sita ijayo, na kiasi cha sifuri au zaidi.',
            'suggestion' => 'Yanayopendekezwa: :quantity (wastani wa miezi mitatu kamili iliyopita, umezungushwa juu). Yabaki au andika yako.',
            'all'        => [
                'action'      => 'Tabiri bidhaa zote',
                'description' => 'Kila bidhaa iliyouzwa katika miezi mitatu kamili iliyopita inapata utabiri unaopendekezwa kwa mwezi utakaouchagua. Utabiri uliokwisha wekwa kwa mwezi huo unabaki.',
                'done'        => 'Utabiri umewekwa kwa bidhaa :count',
                'kept'        => 'Utabiri :count uliokwisha wekwa kwa mwezi huo umebaki.',
            ],
        ],
        'filters' => [
            'from'  => 'Kuanzia',
            'until' => 'Hadi',
        ],
    ],
];
