<?php

return [
    'errors' => [
        'no-card'             => 'Aucune grille tarifaire active n\'est valable pour ce type de service à la date d\'enlèvement.',
        'no-card-in-currency' => 'Aucune grille tarifaire n\'est dans la devise de l\'expédition.',
        'no-line'             => 'Aucun prix des grilles tarifaires ne couvre cette destination et ce poids ou volume.',
        'no-product'          => 'La grille tarifaire « :card » n\'a aucun produit de service de cette société.',
    ],

    'charge' => [
        'action'           => 'Tarifer avec la grille',
        'priced'           => 'Frais ajouté depuis la grille tarifaire',
        'not-priced'       => 'Aucun prix de grille tarifaire',
        'description'      => ':product (:card, :zone)',
        'description-free' => ':product (:card, :zone, gratuit au-delà du seuil)',
        'everywhere'       => 'toutes destinations',
    ],

    'cards' => [
        'model'      => 'Grille tarifaire',
        'navigation' => 'Grilles tarifaires',

        'fields' => [
            'service-type'     => 'Type de service',
            'any-service-type' => 'Tout type de service',
            'basis'            => 'Tarifé au',
            'product'          => 'Facturé comme',
            'product-helper'   => 'Le produit de service sous lequel le frais est facturé.',
            'currency'         => 'Devise',
            'valid-from'       => 'Valable du',
            'valid-until'      => 'Valable jusqu\'au',
            'free-over'        => 'Gratuit quand la marchandise vaut au moins',
            'free-over-helper' => 'Comparé à la valeur déclarée de l\'expédition. Laisser vide pour toujours facturer.',
            'lines'            => 'Prix',
            'zone'             => 'Zone',
            'everywhere'       => 'Partout',
            'from'             => 'De (:unit)',
            'to'               => 'Jusqu\'à (:unit)',
            'to-helper'        => 'Vide : sans limite haute.',
            'fixed-price'      => 'Prix fixe',
            'unit-price'       => 'Prix par :unit',
        ],
    ],

    'zones' => [
        'model'      => 'Zone tarifaire',
        'navigation' => 'Zones tarifaires',

        'fields' => [
            'country'             => 'Pays',
            'state'               => 'État ou région',
            'zip-prefixes'        => 'Codes postaux commençant par',
            'zip-prefixes-helper' => 'Séparez-en plusieurs par des virgules. Vide : tout code postal.',
        ],
    ],
];
