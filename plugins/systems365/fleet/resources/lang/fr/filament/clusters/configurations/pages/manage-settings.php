<?php

return [
    'navigation' => [
        'title' => 'Paramètres',
    ],

    'title'      => 'Paramètres de la flotte',
    'subheading' => 'Paramètres de :company. La flotte s\'active et se désactive par société.',
    'no-company' => 'Choisissez d\'abord une société : les paramètres de la flotte sont propres à chaque société.',

    'sections' => [
        'bookings'                 => 'Réservations',
        'status'                   => 'Statut',
        'integrations'             => 'Suivi GPS',
        'integrations-description' => 'Connectez votre plateforme de suivi GPS pour importer vos véhicules et leur dernière position.',
    ],

    'status' => [
        'enabled'  => 'La flotte est activée pour cette société',
        'disabled' => 'La flotte est désactivée pour cette société',
    ],

    'fields' => [
        'booking-auto-approve-hours'        => 'Approuver d’office jusqu’à (heures)',
        'booking-auto-approve-hours-helper' => 'Laissez vide pour soumettre chaque réservation à un approbateur. Une réservation d’un véhicule précis de cette durée ou moins est approuvée d’office.',
        'booking-max-hours'                 => 'Réservation la plus longue (heures)',
        'booking-max-hours-helper'          => 'Laissez vide pour aucune limite.',
        'booking-no-show-minutes'           => 'Non honorée après (minutes)',
        'booking-no-show-minutes-helper'    => 'Une réservation non retirée ce délai après son début est libérée.',
        'booking-sms'                       => 'SMS pour les réservations',
        'booking-sms-helper'                => 'Envoyés uniquement par le fournisseur SMS de l’entreprise (page de l’entreprise › E-mail et SMS), au mobile de la fiche employé.',
        'telematics-provider'               => 'Plateforme GPS',
        'telematics-provider-helper'        => 'La plateforme de suivi GPS utilisée par cette société. Laissez vide si elle n\'en utilise pas.',
        'telematics-server'                 => 'URL du serveur',
        'telematics-server-helper'          => 'L\'adresse de votre plateforme GPS.',
        'telematics-node'                   => 'Nœud',
        'telematics-node-helper'            => 'PILOT uniquement. Laissez 1 sauf si votre compte utilise un autre nœud.',
        'telematics-username'               => 'Nom d\'utilisateur',
        'telematics-password'               => 'Mot de passe',
    ],

    'actions' => [
        'save' => 'Enregistrer',

        'enable' => [
            'label'        => 'Activer la flotte',
            'heading'      => 'Activer la flotte pour cette société ?',
            'description'  => 'Les véhicules et les chauffeurs deviennent disponibles pour les utilisateurs de cette société qui ont les droits Flotte.',
            'notification' => 'Flotte activée',
        ],

        'disable' => [
            'label'        => 'Désactiver la flotte',
            'heading'      => 'Désactiver la flotte pour cette société ?',
            'description'  => 'La flotte est masquée et aucun véhicule ni chauffeur ne peut être ajouté. Les données sont conservées et la réactivation rétablit l\'accès.',
            'notification' => 'Flotte désactivée',
        ],

        'telematics-sync' => [
            'label'        => 'Synchroniser les véhicules PILOT',
            'heading'      => 'Importer les véhicules depuis PILOT ?',
            'description'  => 'Les véhicules trouvés dans PILOT sont créés ou mis à jour dans la flotte de cette société. Les véhicules absents de PILOT ne sont pas modifiés.',
            'notification' => ':created créés, :updated mis à jour, :skipped ignorés.',
            'error'        => 'La synchronisation PILOT a échoué',
        ],
    ],

    'notifications' => [
        'saved' => 'Paramètres enregistrés',
    ],
];
