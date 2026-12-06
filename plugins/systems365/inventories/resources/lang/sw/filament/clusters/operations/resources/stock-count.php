<?php

return [
    'navigation' => [
        'title'  => 'Hesabu za hisa',
        'single' => 'Hesabu ya hisa',
    ],
    'form' => [
        'location'      => 'Ghala au mahali',
        'location-help' => 'Kila kilichohifadhiwa hapa na mahali chini yake kinaorodheshwa.',
        'counter'       => 'Mhesabuji',
        'scheduled-at'  => 'Tarehe ya kuhesabu',
        'note'          => 'Maelezo',
    ],
    'infolist' => [
        'name'         => 'Hesabu',
        'state'        => 'Hali',
        'kind'         => 'Aina',
        'kinds'        => [
            'manual' => 'Ya mkono',
            'cycle'  => 'Hesabu ya mzunguko',
        ],
        'location'     => 'Ghala au mahali',
        'counter'      => 'Mhesabuji',
        'scheduled-at' => 'Tarehe ya kuhesabu',
        'applied-by'   => 'Imetumiwa na',
        'applied-at'   => 'Ilitumika tarehe',
        'note'         => 'Maelezo',
    ],
    'table' => [
        'name'         => 'Hesabu',
        'location'     => 'Ghala au mahali',
        'counter'      => 'Mhesabuji',
        'scheduled-at' => 'Tarehe ya kuhesabu',
        'lines'        => 'Mistari',
        'state'        => 'Hali',
    ],
    'actions' => [
        'cycle-counts' => [
            'label'       => 'Unda hesabu za mzunguko',
            'description' => 'Huorodhesha bidhaa zinazostahili kuhesabiwa kwa daraja A, B au C, hesabu moja kwa kila ghala. Hii pia hufanyika kila asubuhi.',
            'done'        => '{0} Hakuna kinachostahili kuhesabiwa.|{1} Hesabu :count ya mzunguko imeundwa.|[2,*] Hesabu :count za mzunguko zimeundwa.',
        ],
        'frequencies' => [
            'label'       => 'Mara za kuhesabu',
            'description' => 'Kila daraja huhesabiwa mara ngapi. Madaraja hukokotolewa kila mwezi kutoka mauzo ya miezi 12 iliyopita: A ni 80% ya thamani, B ni 15% inayofuata, C ni iliyobaki.',
            'a'           => 'Daraja A kila',
            'b'           => 'Daraja B kila',
            'c'           => 'Daraja C kila',
            'days'        => 'siku',
            'saved'       => 'Mara za kuhesabu zimehifadhiwa.',
        ],
        'start' => [
            'label' => 'Anza kuhesabu',
            'done'  => 'Kuhesabu kumeanza.',
        ],
        'print' => [
            'label' => 'Chapisha karatasi ya kuhesabu',
        ],
        'submit' => [
            'label'       => 'Wasilisha',
            'description' => 'Kuhesabu kunafungwa na hesabu inasubiri mtu mwenye ruhusa ya kuitumia. Mistari iliyoachwa wazi haibadilishwi.',
            'done'        => 'Hesabu imewasilishwa.',
        ],
        'apply' => [
            'label'       => 'Tumia kwenye hisa',
            'description' => 'Kila mstari uliohesabiwa unakuwa hisa iliyopo, ukirekodiwa kama marekebisho. Bidhaa zilizosogezwa tangu kuhesabu kuanze zinazingatiwa.',
            'done'        => 'Hisa imesasishwa kutoka kwa hesabu.',
        ],
        'cancel' => [
            'label' => 'Ghairi hesabu',
            'done'  => 'Hesabu imeghairiwa.',
        ],
    ],
    'lines' => [
        'title'          => 'Mistari',
        'location'       => 'Mahali',
        'product'        => 'Bidhaa',
        'lot'            => 'Kundi',
        'expected'       => 'Inatarajiwa',
        'counted'        => 'Imehesabiwa',
        'difference'     => 'Tofauti',
        'applied'        => 'Imetumika',
        'counted-filter' => 'Imehesabiwa',
        'add'            => [
            'label' => 'Ongeza mstari',
        ],
    ],
    'sheet' => [
        'title'      => 'Karatasi ya kuhesabu',
        'location'   => 'Ghala au mahali',
        'counter'    => 'Mhesabuji',
        'date'       => 'Tarehe',
        'place'      => 'Mahali',
        'product'    => 'Bidhaa',
        'lot'        => 'Kundi',
        'unit'       => 'Kipimo',
        'counted'    => 'Imehesabiwa',
        'empty'      => 'Hakuna hisa hapa.',
        'counted-by' => 'Imehesabiwa na (jina na sahihi)',
        'checked-by' => 'Imekaguliwa na (jina na sahihi)',
    ],
];
