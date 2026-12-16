<?php

return [
    'relation' => [
        'title'   => 'Arrêts',
        'columns' => [
            'sequence' => 'Ordre',
            'type'     => 'Type',
            'shipment' => 'Expédition',
            'place'    => 'Lieu',
            'distance' => 'Distance (km)',
            'eta'      => 'Arrivée prévue',
            'locked'   => 'Verrouillé',
            'state'    => 'État',
        ],
    ],

    'actions' => [
        'planRoute' => [
            'label'        => 'Planifier les distances',
            'heading'      => 'Planifier distances et heures d’arrivée',
            'description'  => 'Demande au serveur d’itinéraires la distance et le temps de conduite entre les arrêts, dans leur ordre actuel.',
            'notification' => 'Distances et heures d’arrivée planifiées.',
        ],
        'optimiseRoute' => [
            'label'        => 'Proposer un ordre des arrêts',
            'heading'      => 'Proposer un ordre plus court',
            'description'  => 'Réordonne les arrêts non verrouillés et non visités, en gardant chaque enlèvement avant sa livraison, puis planifie les distances.',
            'notification' => 'Arrêts réordonnés et planifiés.',
        ],
        'moveUp' => [
            'label'        => 'Monter',
            'notification' => 'Arrêt monté.',
        ],
        'moveDown' => [
            'label'        => 'Descendre',
            'notification' => 'Arrêt descendu.',
        ],
        'lock' => [
            'label'        => 'Verrouiller',
            'notification' => 'Arrêt verrouillé à sa place.',
        ],
        'unlock' => [
            'label'        => 'Déverrouiller',
            'notification' => 'Arrêt déverrouillé.',
        ],
        'editLeg' => [
            'label'         => 'Distance et position',
            'distance'      => 'Distance depuis l’arrêt précédent (km)',
            'distance-help' => 'Saisie à la main. La distance prévue de la tournée est la somme de ses arrêts.',
            'latitude'      => 'Latitude',
            'longitude'     => 'Longitude',
            'notification'  => 'Arrêt enregistré.',
        ],
    ],

    'refused' => 'Action impossible',

    'fields' => [
        'planned-distance' => 'Distance prévue (km)',
        'planned-duration' => 'Temps de conduite prévu (minutes)',
        'routing-source'   => 'Planifié par',
    ],

    'settings' => [
        'section'               => 'Planification des itinéraires',
        'description'           => 'Les arrêts peuvent toujours être ordonnés et mesurés à la main. Un serveur d’itinéraires ajoute les distances prévues, les heures d’arrivée et un ordre d’arrêts proposé.',
        'provider'              => 'Planification des itinéraires',
        'osrm-url'              => 'Adresse du serveur d’itinéraires',
        'osrm-url-help'         => 'Adresse HTTPS de votre propre serveur OSRM. Laissez vide pour utiliser le serveur de la plateforme, s’il y en a un.',
        'platform-server'       => 'Le serveur d’itinéraires de la plateforme est utilisé.',
        'geoapify-key'          => 'Clé API Geoapify',
        'geoapify-key-help'     => 'Créez une clé sur geoapify.com. Elle est chiffrée et n\'est plus jamais affichée. Laissez vide pour garder la clé enregistrée.',
        'geoapify-key-saved'    => 'Une clé est enregistrée. Saisissez-en une nouvelle pour la remplacer.',
        'geoapify-platform-key' => 'La clé Geoapify de la plateforme est utilisée.',
        'geoapify-mode'         => 'Type de véhicule pour les itinéraires',
        'geoapify-modes'        => [
            'drive'                 => 'Voiture ou fourgon',
            'light_truck'           => 'Camion léger (3,5 t)',
            'medium_truck'          => 'Camion moyen (7,5 t)',
            'truck'                 => 'Camion (22 t)',
            'heavy_truck'           => 'Poids lourd (40 t)',
            'long_truck'            => 'Camion long (34 m)',
            'truck_dangerous_goods' => 'Camion de matières dangereuses',
        ],
    ],

    'refusals' => [
        'no-neighbour'            => 'Aucun arrêt avec lequel échanger dans cette direction.',
        'stop-locked'             => 'Un arrêt verrouillé ne peut pas être déplacé. Déverrouillez-le d’abord.',
        'stop-visited'            => 'Un arrêt déjà visité ne peut pas être déplacé.',
        'delivery-before-pickup'  => 'Une livraison ne peut pas précéder l’enlèvement de la même expédition.',
        'negative-distance'       => 'Une distance ne peut pas être négative.',
        'bad-coordinates'         => 'Saisissez la latitude et la longitude, dans leurs plages valides.',
        'manual-cannot-plan'      => 'Cette société planifie les itinéraires à la main. Choisissez d’abord un serveur d’itinéraires dans les paramètres Logistique.',
        'too-few-stops'           => 'Une tournée doit avoir au moins deux arrêts pour planifier un itinéraire.',
        'missing-coordinates'     => 'Ces arrêts n’ont pas encore de position : :stops.',
        'locked-order-impossible' => 'Les arrêts verrouillés ne laissent aucun ordre gardant chaque enlèvement avant sa livraison.',
        'not-on-trip'             => 'Cet arrêt n’est sur aucune tournée.',
        'trip-closed'             => 'L’itinéraire d’une tournée terminée ou annulée ne peut pas changer.',
        'provider-unreachable'    => 'Le serveur d’itinéraires est injoignable. Réessayez plus tard.',
        'provider-failed'         => 'Le serveur d’itinéraires n’a pas pu planifier cet itinéraire.',
        'too-many-stops'          => 'Le serveur d’itinéraires planifie au plus :max arrêts à la fois.',
        'url-not-https'           => 'L’adresse du serveur d’itinéraires doit commencer par https://.',
        'url-has-credentials'     => 'L’adresse du serveur d’itinéraires ne peut pas contenir d’identifiant ni de mot de passe.',
        'url-demo-server'         => 'Le serveur de démonstration public OSRM n’est pas destiné à la production. Utilisez votre propre serveur.',
        'url-not-public'          => 'L’adresse du serveur d’itinéraires doit être une adresse internet publique.',
        'osrm-needs-url'          => 'Saisissez l’adresse du serveur d’itinéraires.',
        'geoapify-needs-key'      => 'Saisissez la clé API Geoapify.',
        'geoapify-key-format'     => 'Une clé API Geoapify ne contient que des lettres, des chiffres, des tirets et des traits de soulignement.',
        'geoapify-test-failed'    => 'La clé n\'a pas pu être vérifiée auprès de Geoapify : rien n\'a été enregistré. :reason',
        'geoapify-key-refused'    => 'Geoapify a refusé la clé API. Vérifiez la clé et votre abonnement Geoapify.',
    ],

    'integration' => [
        'title'              => 'Geoapify (planification d\'itinéraires)',
        'description'        => 'La clé Geoapify de DEKA, utilisée par toutes les entreprises qui planifient avec Geoapify sans clé propre.',
        'status'             => 'Clé',
        'status-saved'       => 'Enregistrée ici',
        'status-environment' => 'Depuis l\'environnement du serveur',
        'status-none'        => 'Non définie',
        'tested-at'          => 'Dernière vérification',
        'key'                => 'Clé API Geoapify',
        'key-help'           => 'La clé est vérifiée par un appel à Geoapify avant l\'enregistrement. Elle est chiffrée et ne s\'affiche plus jamais.',
        'saved'              => 'Clé Geoapify vérifiée et enregistrée',
        'removed'            => 'Clé Geoapify supprimée',

        'actions' => [
            'set'                => 'Définir la clé',
            'remove'             => 'Supprimer la clé',
            'remove-description' => 'Les entreprises sans clé propre utiliseront la clé de l\'environnement du serveur, ou la planification manuelle s\'il n\'y en a pas.',
        ],
    ],
];
