<?php

return [
    'errors' => [
        'no-card'             => 'No active rate card is valid for this service type on the pickup date.',
        'no-card-in-currency' => 'No rate card is in the shipment\'s currency.',
        'no-line'             => 'No price on the rate cards covers this destination and this weight or volume.',
        'no-product'          => 'The rate card ":card" has no service product of this company.',
    ],

    'charge' => [
        'action'           => 'Price from rate card',
        'priced'           => 'Charge added from the rate card',
        'not-priced'       => 'No rate card price',
        'description'      => ':product (:card, :zone)',
        'description-free' => ':product (:card, :zone, free over the threshold)',
        'everywhere'       => 'all destinations',
    ],

    'cards' => [
        'model'      => 'Rate card',
        'navigation' => 'Rate cards',

        'fields' => [
            'service-type'     => 'Service type',
            'any-service-type' => 'Any service type',
            'basis'            => 'Priced by',
            'product'          => 'Charged as',
            'product-helper'   => 'The service product the charge is invoiced as.',
            'currency'         => 'Currency',
            'valid-from'       => 'Valid from',
            'valid-until'      => 'Valid until',
            'free-over'        => 'Free when goods are worth at least',
            'free-over-helper' => 'Compared with the shipment\'s declared value. Leave empty to always charge.',
            'lines'            => 'Prices',
            'zone'             => 'Zone',
            'everywhere'       => 'Everywhere',
            'from'             => 'From (:unit)',
            'to'               => 'Up to (:unit)',
            'to-helper'        => 'Empty: no upper limit.',
            'fixed-price'      => 'Fixed price',
            'unit-price'       => 'Price per :unit',
        ],
    ],

    'zones' => [
        'model'      => 'Rate zone',
        'navigation' => 'Rate zones',

        'fields' => [
            'country'             => 'Country',
            'state'               => 'State or region',
            'zip-prefixes'        => 'Postal codes starting with',
            'zip-prefixes-helper' => 'Separate several with commas. Empty: any postal code.',
        ],
    ],
];
