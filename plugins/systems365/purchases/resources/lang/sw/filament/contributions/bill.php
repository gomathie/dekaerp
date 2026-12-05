<?php

return [
    'linked-order' => [
        'label' => 'Agizo la ununuzi',
    ],

    'goods' => [
        'label'    => 'Bidhaa',
        'waiting'  => 'Zinasubiri kupokelewa',
        'received' => 'Zimepokelewa',
        'confirm'  => 'Weka alama kwamba bidhaa za agizo la ununuzi la bili hii zimepokelewa. Hisa huongezeka mara moja.',
    ],

    'landed-cost' => [
        'label'       => 'Ongeza kwenye gharama ya hisa',
        'heading'     => 'Ongeza usafirishaji, ushuru au uondoaji forodhani kwenye gharama ya hisa',
        'description' => 'Gharama zilizochaguliwa zinagawanywa kati ya bidhaa zilizopokelewa kwenye mizigo iliyochaguliwa, kwa thamani yake. Bidhaa zilizo bado stoo zinapanda gharama; zilizokwisha uzwa zinaongeza gharama ya bidhaa zilizouzwa.',
        'lines'       => 'Gharama kwenye bili hii',
        'orders'      => 'Mzigo (agizo la ununuzi)',
        'orders-hint' => 'Kila mzigo una usafirishaji, ushuru na uondoaji forodhani wake. Agizo la bili hii limechaguliwa tayari.',
        'submit'      => 'Ongeza kwenye gharama ya hisa',
        'done'        => 'Imeongezwa kwenye gharama ya hisa.',
        'applied'     => 'Imeongezwa kwenye gharama ya hisa',
        'entry'       => 'Gharama za kufikisha :bill → :orders',
        'reversed'    => 'Gharama za kufikisha za :bill zimeondolewa',

        'split-for'           => 'Gawanya :charge',
        'split-label'         => 'Gawanya',
        'description-expense' => 'Malipo haya (ushuru, gharama za bandari) yanagawanywa kati ya bidhaa zilizopokelewa kwenye mizigo iliyochaguliwa. Bidhaa zilizo bado stoo zinapanda gharama; zilizokwisha uzwa zinaongeza gharama ya bidhaa zilizouzwa.',

        'split' => [
            'value'    => 'Kwa thamani',
            'quantity' => 'Kwa idadi',
            'weight'   => 'Kwa uzito',
            'equal'    => 'Sawa sawa',
        ],

        'summary' => [
            'title'          => 'Gharama za kufikisha',
            'charge'         => 'Gharama',
            'split'          => 'Mgawanyo',
            'amount'         => 'Kiasi',
            'total'          => 'Jumla ya gharama za kufikisha',
            'product'        => 'Bidhaa',
            'quantity'       => 'Imepokelewa',
            'goods-unit'     => 'Bidhaa kwa kipimo',
            'landed-unit'    => 'Kufikisha kwa kipimo',
            'total-unit'     => 'Gharama kwa kipimo',
            'shipment-total' => 'Jumla ya mzigo',
        ],

        'errors' => [
            'not-available'         => 'Gharama za kufikisha zinahitaji bili ya muuzaji iliyothibitishwa katika kampuni inayorekodi thamani ya hisa bidhaa zinapohama.',
            'not-allowed'           => 'Huruhusiwi kubadilisha bili hii.',
            'no-lines'              => 'Chagua angalau gharama moja ya bili hii ambayo bado haijaongezwa kwenye gharama ya hisa.',
            'no-orders'             => 'Chagua mzigo wenye bidhaa zilizopokelewa.',
            'not-available-expense' => 'Gharama za kufikisha zinahitaji gharama iliyorekodiwa katika kampuni inayorekodi thamani ya hisa bidhaa zinapohama.',
            'not-allowed-expense'   => 'Huruhusiwi kubadilisha gharama hii.',
            'no-weight'             => 'Bidhaa za mizigo iliyochaguliwa hazina uzito. Weka uzito kwenye bidhaa, au gawanya kwa njia nyingine.',
            'no-goods'              => 'Mizigo iliyochaguliwa haina bidhaa zilizopokelewa zenye thamani ya kugawanya gharama.',
        ],
    ],
];
