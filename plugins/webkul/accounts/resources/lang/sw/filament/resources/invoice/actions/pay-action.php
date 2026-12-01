<?php

return [
    'title' => 'Rekodi malipo',

    'paid-now' => [
        'label'       => 'Imelipwa sasa',
        'helper'      => 'Kuhifadhi kunathibitisha ankara na kurekodi malipo kamili.',
        'invalid'     => 'Njia hii ya kulipa haiwezi kutumika kwa ankara hii.',
        'not-allowed' => 'Huna ruhusa ya kurekodi malipo.',
    ],

    'form' => [
        'more-options' => 'Chaguo zaidi',
        'hints'        => [
            'balance-after'  => 'Salio baada ya malipo haya: :amount',
            'kept-as-credit' => ':amount itawekwa kama mkopo wa mteja huyu',
        ],
        'fields'       => [
            'paid-how'               => 'Ililipwa vipi?',
            'new-way'                => 'Njia mpya ya kulipa (k.m. Wave, kadi)',
            'journal'                => 'Jarida',
            'amount'                 => 'Kiasi',
            'currency'               => 'Sarafu',
            'payment-method-line'    => 'Njia ya malipo',
            'payment-date'           => 'Tarehe ya malipo',
            'recipient-bank-account' => 'Akaunti ya benki ya mpokeaji',
            'communication'          => 'Kumbukumbu namba',
            'communication-help'     => 'Namba ya muamala, hundi au Mobile Money. Huanza na namba ya ankara.',
        ],
    ],

    'notifications' => [
        'payment-failed' => [
            'title'      => 'Malipo yameshindwa',
            'plain-body' => 'Malipo haya hayakuweza kuandaliwa. Timu yetu imearifiwa. Tafadhali jaribu tena baada ya muda mfupi, au wasiliana na huduma kwa wateja.',
        ],
    ],
];
