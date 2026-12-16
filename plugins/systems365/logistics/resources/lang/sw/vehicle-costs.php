<?php

return [
    'document-check' => [
        'warn'  => 'Onya na uache safari iondoke',
        'block' => 'Kataa kutuma',
    ],

    'expense' => [
        'fuel'     => 'Mafuta: lita :litres kwenye :station',
        'service'  => 'Huduma: :description',
        'contract' => ':type :number, kipindi kuanzia :period',
    ],

    'errors' => [
        'no-category' => 'Hakuna aina ya gharama inayotumika yenye msimbo :code, kwa hiyo gharama hii haiwezi kurekodiwa. Ongeza moja kwenye Usafirishaji > Mipangilio > Aina za gharama.',
    ],

    'trip' => [
        'section'        => 'Mafuta na uzalishaji wa hewa',
        'litres'         => 'Mafuta yaliyonunuliwa safarini (L)',
        'co2'            => 'CO2 kutoka kwa mafuta hayo',
        'odometer-lower' => 'Usomaji wa kuanzia wa km :reading ni chini ya km :last za gari tarehe :date. Kagua usomaji wa odomita.',
    ],

    'report' => [
        'title'        => 'Gharama za magari',
        'subheading'   => 'Gharama zilizoidhinishwa na kutozwa kwa kila gari katika kipindi kilichochaguliwa, au siku 30 zilizopita, dhidi ya mapato ya mizigo iliyobeba. Kiasi kinajumlishwa kama kilivyorekodiwa, bila kubadilisha sarafu.',
        'not-measured' => 'Haijapimwa',
        'columns'      => [
            'vehicle'        => 'Gari',
            'fuel'           => 'Mafuta',
            'services'       => 'Huduma',
            'contracts'      => 'Mikataba',
            'subcontracting' => 'Ukandarasi mdogo',
            'other'          => 'Nyingine',
            'total'          => 'Jumla ya gharama',
            'revenue'        => 'Mapato',
            'km'             => 'Km',
            'cost_per_km'    => 'Gharama kwa km',
            'co2'            => 'CO2',
            'consumption'    => 'Mafuta (L/100 km)',
        ],
        'filters' => [
            'vehicle-type' => 'Aina ya gari',
        ],
    ],
];
