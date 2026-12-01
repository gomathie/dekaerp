<?php

return [
    'common' => [
        'product'         => 'Produit',
        'category'        => 'Catégorie',
        'warehouse'       => 'Entrepôt',
        'on-hand'         => 'En stock',
        'value'           => 'Valeur au coût',
        'unit-cost'       => 'Coût unitaire',
        'total'           => 'Total',
        'export'          => 'Exporter',
        'export-complete' => 'Votre export de :count lignes est prêt.',
    ],

    'by-warehouse' => [
        'title'      => 'Stock par entrepôt',
        'subheading' => 'Ce que chaque entrepôt détient, ce qui est réservé pour les commandes et ce qui reste disponible.',

        'columns' => [
            'reserved'  => 'Réservé',
            'available' => 'Disponible',
        ],
    ],

    'ageing' => [
        'title'      => 'Ancienneté du stock',
        'subheading' => 'Depuis combien de temps le stock est là, à partir de son arrivée.',

        'columns' => [
            'age-0-30'    => '0–30 jours',
            'age-31-60'   => '31–60 jours',
            'age-61-90'   => '61–90 jours',
            'age-over-90' => 'Plus de 90 jours',
            'oldest'      => 'Le plus ancien depuis',
        ],
    ],

    'slow-movers' => [
        'title'        => 'Articles à rotation lente',
        'subheading'   => 'Produits en stock qui ne sont pas sortis vers un client ou la production pendant la période choisie.',
        'never'        => 'Jamais',
        'period'       => 'Sans sortie depuis :days jours',
        'period-field' => 'Période',

        'columns' => [
            'last-out' => 'Dernière sortie',
        ],
    ],

    'forecast' => [
        'title'      => 'Prévision de stock',
        'subheading' => 'En stock, plus les réceptions à venir, moins les livraisons à faire.',
        'short-only' => 'Ruptures seulement',

        'columns' => [
            'incoming' => 'Entrées',
            'outgoing' => 'Sorties',
            'forecast' => 'Prévision',
        ],
    ],
];
