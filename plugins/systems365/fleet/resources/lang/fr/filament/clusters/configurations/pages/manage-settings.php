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
        'telematics-api-version'            => 'Version de l’API PILOT',
        'telematics-api-version-helper'     => 'Les comptes PILOT utilisent la v2 jusqu’ici. Choisissez la v3 seulement si PILOT vous a donné l’accès v3.',
        'telematics-pilot-link'             => 'Lien PILOT',
        'telematics-pilot-link-helper'      => 'L’adresse que vous ouvrez pour vous connecter à PILOT, par exemple https://pilot-gps.africa. Seuls les serveurs de PILOT sont acceptés.',
        'telematics-account'                => 'Compte',
        'telematics-token'                  => 'Jeton d’accès',
        'telematics-token-helper'           => 'Créez dans Wialon un jeton limité à la consultation et au suivi en ligne, de préférence pour un utilisateur séparé. Ne donnez jamais un jeton à accès complet.',
        'telematics-plate-field'            => 'Champ de la plaque',
        'telematics-plate-field-helper'     => 'Le nom du champ de profil Wialon qui contient la plaque d’immatriculation. Laissez vide pour registration_plate.',
        'telematics-allow-http'             => 'Autoriser le HTTP simple',
        'telematics-allow-http-helper'      => 'Attention : sans HTTPS, le nom du compte et le code de connexion circulent sans chiffrement. Activez-le seulement si la plateforme ne répond pas en HTTPS.',
        'telematics-last-run'               => 'Dernière synchronisation GPS',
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
            'label'        => 'Synchroniser maintenant',
            'heading'      => 'Importer les véhicules et les positions depuis la plateforme GPS ?',
            'description'  => 'Les véhicules trouvés sur la plateforme sont créés ou mis à jour dans la flotte de cette société, et leurs dernières positions sont enregistrées. Un véhicule venu de la plateforme qui n’y figure plus est rendu inactif, jamais supprimé. Les véhicules saisis à la main ne sont pas touchés.',
            'notification' => ':created créés, :updated mis à jour, :skipped ignorés, :missing absents de la plateforme (laissés tels quels), :positions positions enregistrées.',
            'error'        => 'La synchronisation GPS a échoué',
        ],
    ],

    'notifications' => [
        'saved'              => 'Paramètres enregistrés',
        'connection-failed'  => 'Non enregistré : la connexion GPS n’a pas passé son test',
        'connection-refused' => 'La plateforme a refusé la connexion. Vérifiez le compte et le mot de passe.',
    ],

    'last-run' => [
        'never'   => 'Pas encore synchronisé',
        'running' => 'En cours depuis :time',
        'done'    => 'Terminée :time',
        'failed'  => 'Échec :time : :message',
    ],
];
