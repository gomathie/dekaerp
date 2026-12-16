<?php

return [
    'errors' => [
        'no-card'             => 'Hakuna jedwali la bei linalotumika kwa aina hii ya huduma siku ya kuchukua.',
        'no-card-in-currency' => 'Hakuna jedwali la bei kwa sarafu ya usafirishaji.',
        'no-line'             => 'Hakuna bei kwenye majedwali ya bei inayohusu mahali hapa na uzito au ujazo huu.',
        'no-product'          => 'Jedwali la bei ":card" halina bidhaa ya huduma ya kampuni hii.',
    ],

    'charge' => [
        'action'           => 'Weka bei kutoka jedwali',
        'priced'           => 'Gharama imeongezwa kutoka jedwali la bei',
        'not-priced'       => 'Hakuna bei ya jedwali',
        'description'      => ':product (:card, :zone)',
        'description-free' => ':product (:card, :zone, bure juu ya kiwango)',
        'everywhere'       => 'maeneo yote',
    ],

    'cards' => [
        'model'      => 'Jedwali la bei',
        'navigation' => 'Majedwali ya bei',

        'fields' => [
            'service-type'     => 'Aina ya huduma',
            'any-service-type' => 'Aina yoyote ya huduma',
            'basis'            => 'Bei kwa',
            'product'          => 'Hutozwa kama',
            'product-helper'   => 'Bidhaa ya huduma ambayo gharama hutozwa kwayo kwenye ankara.',
            'currency'         => 'Sarafu',
            'valid-from'       => 'Inatumika kuanzia',
            'valid-until'      => 'Inatumika hadi',
            'free-over'        => 'Bure mzigo ukiwa na thamani ya angalau',
            'free-over-helper' => 'Hulinganishwa na thamani iliyotangazwa ya usafirishaji. Acha wazi ili kutoza kila mara.',
            'lines'            => 'Bei',
            'zone'             => 'Eneo',
            'everywhere'       => 'Kila mahali',
            'from'             => 'Kuanzia (:unit)',
            'to'               => 'Hadi (:unit)',
            'to-helper'        => 'Wazi: hakuna kikomo cha juu.',
            'fixed-price'      => 'Bei maalum',
            'unit-price'       => 'Bei kwa :unit',
        ],
    ],

    'zones' => [
        'model'      => 'Eneo la bei',
        'navigation' => 'Maeneo ya bei',

        'fields' => [
            'country'             => 'Nchi',
            'state'               => 'Jimbo au mkoa',
            'zip-prefixes'        => 'Misimbo ya posta inayoanza na',
            'zip-prefixes-helper' => 'Tenganisha kadhaa kwa koma. Wazi: msimbo wowote wa posta.',
        ],
    ],
];
