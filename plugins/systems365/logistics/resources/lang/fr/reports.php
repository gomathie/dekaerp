<?php

$dateFilters = [
    'from'    => 'Du',
    'until'   => 'Au',
    'between' => 'Du :from au :until',
    'since'   => 'Depuis le :from',
    'up-to'   => 'Jusqu’au :until',
];

/*
 * Vehicle and driver trip history are the same table with a different filter in
 * front, so they share their column and filter labels rather than keeping two
 * copies to drift apart. TripHistoryExporter labels its file from the
 * vehicle-trips keys whichever page it was started from, which is only correct
 * while the two sets are identical - keep them so.
 */
$tripColumns = [
    'reference' => 'Trajet',
    'vehicle'   => 'Véhicule',
    'driver'    => 'Chauffeur',
    'state'     => 'Statut',
    'started'   => 'Démarré',
    'ended'     => 'Terminé',
    'shipments' => 'Expéditions',
    'distance'  => 'Distance',
];

$tripFilters = $dateFilters + [
    'vehicle' => 'Véhicule',
    'driver'  => 'Chauffeur',
    'state'   => 'Statut',
];

return [
    'export'          => 'Exporter',
    'export-complete' => ':count lignes exportées.',

    'shipment-register' => [
        'title'  => 'Registre des expéditions',
        'export' => 'Exporter vers Excel',

        'columns' => [
            'reference'   => 'Expédition',
            'customer'    => 'Client',
            'state'       => 'Statut',
            'origin'      => 'De',
            'destination' => 'À',
            'expected'    => 'Prévue',
            'delivered'   => 'Livrée',
            'company'     => 'Société',
        ],

        'filters' => $dateFilters + [
            'state'    => 'Statut',
            'customer' => 'Client',
        ],
    ],

    'delivery-performance' => [
        'title'      => 'Performance des livraisons',
        'subheading' => 'Mesurée par rapport à la date de livraison prévue. Les expéditions sans date prévue ne sont pas évaluées.',
        'export'     => 'Exporter vers Excel',

        'columns' => [
            'reference' => 'Expédition',
            'customer'  => 'Client',
            'expected'  => 'Prévue',
            'delivered' => 'Livrée',
            'outcome'   => 'Résultat',
            'delay'     => 'Retard de',
        ],

        'outcomes' => [
            'on-time'      => 'À l’heure',
            'late'         => 'En retard',
            'failed'       => 'Échec',
            'overdue'      => 'Échue',
            'pending'      => 'En cours',
            'not-measured' => 'Aucune date promise',
        ],

        'filters' => $dateFilters + [
            'customer'    => 'Client',
            'late-only'   => 'En retard uniquement',
            'failed-only' => 'Échecs uniquement',
        ],
    ],

    'profitability' => [
        'title'      => 'Rentabilité des expéditions',
        'subheading' => 'Frais facturables comparés aux coûts approuvés, chacun dans la devise de l’expédition. Les coûts en brouillon ne sont pas comptabilisés.',
        'export'     => 'Exporter vers Excel',

        'columns' => [
            'reference' => 'Expédition',
            'customer'  => 'Client',
            'revenue'   => 'Revenus',
            'costs'     => 'Coûts',
            'margin'    => 'Marge',
            'currency'  => 'Devise',
        ],

        'filters' => $dateFilters + [
            'customer'     => 'Client',
            'loss-making'  => 'Déficitaires uniquement',
        ],
    ],

    'vehicle-trips' => [
        'title'   => 'Historique des trajets du véhicule',
        'export'  => 'Exporter vers Excel',
        'columns' => $tripColumns,
        'filters' => $tripFilters,
    ],

    'driver-trips' => [
        'title'   => 'Historique des trajets du chauffeur',
        'export'  => 'Exporter vers Excel',
        'columns' => $tripColumns,
        'filters' => $tripFilters,
    ],

    'fleet-utilisation' => [
        'title'        => 'Utilisation de la flotte',
        'subheading'   => 'Par véhicule sur la période choisie, ou les 30 derniers jours sans dates. Chaque chiffre indique sa source ; une donnée manquante s’affiche comme non mesurée, jamais comme 0.',
        'fleet-total'  => 'Toute la flotte',
        'period'       => 'Du :from au :until',
        'not-measured' => 'Non mesuré',
        'filters'      => $dateFilters + [
            'vehicle-type' => 'Type de véhicule',
        ],

        'columns' => [
            'vehicle'         => 'Véhicule',
            'availability'    => 'Disponibilité',
            'utilisation'     => 'Utilisation',
            'load_factor'     => 'Taux de chargement',
            'empty_running'   => 'Roulage à vide',
            'productive_time' => 'Temps productif',
            'on_time'         => 'À l’heure',
            'trips'           => 'Trajets',
            'km'              => 'Km',
        ],

        'sources' => [
            'none'            => 'Non mesuré',
            'availability'    => 'Immobilisations enregistrées',
            'utilisation'     => ':deployed jours sur :available avec un trajet',
            'load-factor'     => 'Poids ou volume des expéditions',
            'empty-running'   => 'Estimé d’après les écarts de compteur',
            'productive-time' => 'Durée des trajets, estimée',
            'on-time'         => ':count livraisons avec une date promise',
            'trips'           => 'Commencés dans la période',
            'km'              => 'Compteur kilométrique',
            'km-partly'       => 'Compteur ; :count trajets non mesurés',
        ],
    ],
];
