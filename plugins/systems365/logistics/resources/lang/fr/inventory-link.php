<?php

return [
    'actions' => [
        'from-delivery' => [
            'label'        => 'Depuis une livraison',
            'notification' => 'Expédition créée depuis la livraison.',
        ],
        'trip-from-deliveries' => [
            'label'        => 'Tournée depuis des livraisons',
            'notification' => 'Tournée créée avec les livraisons choisies.',
        ],
        'add-deliveries' => [
            'label'        => 'Ajouter des livraisons',
            'notification' => 'Livraisons ajoutées à la tournée.',
        ],
    ],

    'fields' => [
        'delivery'        => 'Livraison',
        'deliveries'      => 'Livraisons',
        'deliveries-help' => 'Livraisons prêtes ou terminées qui ne sont sur aucune expédition.',
    ],

    'columns' => [
        'loading-order' => 'Ordre de chargement',
    ],

    'refused'        => 'Action impossible',
    'event-note'     => 'Créée depuis la livraison :delivery.',
    'delivered-note' => 'L’expédition :shipment a été livrée le :date.',

    'refusals' => [
        'not-found'          => 'Cette livraison est introuvable.',
        'not-a-delivery'     => 'Cette opération n’est pas une livraison à un client.',
        'not-ready'          => 'La livraison :delivery est :state. Seule une livraison prête ou terminée peut être expédiée.',
        'already-shipped'    => 'La livraison :delivery est déjà sur l’expédition :shipment.',
        'no-customer'        => 'La livraison :delivery n’a pas de client.',
        'none-chosen'        => 'Choisissez au moins une livraison.',
        'other-company'      => 'La livraison :delivery appartient à une autre société.',
        'trip-closed'        => 'La tournée :trip est déjà partie. On ne peut ajouter des livraisons qu’à une tournée planifiée ou affectée.',
        'crew-other-company' => 'Le véhicule, la remorque et le chauffeur doivent appartenir à la société de la tournée.',
    ],
];
