<?php

return [
    'actions' => [
        'from-delivery' => [
            'label'        => 'Kutoka kwa uwasilishaji',
            'notification' => 'Usafirishaji umeundwa kutoka kwa uwasilishaji.',
        ],
        'trip-from-deliveries' => [
            'label'        => 'Safari kutoka kwa uwasilishaji',
            'notification' => 'Safari imeundwa na uwasilishaji uliochaguliwa.',
        ],
        'add-deliveries' => [
            'label'        => 'Ongeza uwasilishaji',
            'notification' => 'Uwasilishaji umeongezwa kwenye safari.',
        ],
    ],

    'fields' => [
        'delivery'        => 'Uwasilishaji',
        'deliveries'      => 'Uwasilishaji',
        'deliveries-help' => 'Uwasilishaji ulio tayari au uliokamilika ambao bado hauko kwenye usafirishaji wowote.',
    ],

    'columns' => [
        'loading-order' => 'Mpangilio wa kupakia',
    ],

    'refused'        => 'Haikuwezekana kufanya hivi',
    'event-note'     => 'Imeundwa kutoka kwa uwasilishaji :delivery.',
    'delivered-note' => 'Usafirishaji :shipment uliwasilishwa tarehe :date.',

    'refusals' => [
        'not-found'          => 'Uwasilishaji huo haukupatikana.',
        'not-a-delivery'     => 'Operesheni hiyo si uwasilishaji kwa mteja.',
        'not-ready'          => 'Uwasilishaji :delivery uko katika hali :state. Ni uwasilishaji ulio tayari au uliokamilika tu unaoweza kusafirishwa.',
        'already-shipped'    => 'Uwasilishaji :delivery tayari uko kwenye usafirishaji :shipment.',
        'no-customer'        => 'Uwasilishaji :delivery hauna mteja.',
        'none-chosen'        => 'Chagua angalau uwasilishaji mmoja.',
        'other-company'      => 'Uwasilishaji :delivery ni wa kampuni nyingine.',
        'trip-closed'        => 'Safari :trip tayari imeondoka. Uwasilishaji unaweza kuongezwa tu kwenye safari iliyopangwa au iliyokabidhiwa.',
        'crew-other-company' => 'Gari, trela na dereva lazima wawe wa kampuni ya safari.',
    ],
];
