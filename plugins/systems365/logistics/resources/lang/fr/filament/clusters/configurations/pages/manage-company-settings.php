<?php

return [
    'navigation' => [
        'title' => 'Paramètres',
    ],

    'title'      => 'Paramètres de logistique',
    'subheading' => 'Paramètres pour :company. La logistique est activée et désactivée séparément pour chaque société.',
    'no-company' => 'Sélectionnez d’abord une société : les paramètres de logistique sont conservés par société.',

    'sections' => [
        'status'                   => 'Statut',
        'delivery'                 => 'Preuve de livraison',
        'operations'               => 'Opérations',
        'accounting'               => 'Comptabilité',
        'integrations'             => 'Intégrations télématiques',
        'integrations-description' => 'Connectez des fournisseurs GPS pour importer votre flotte.',
    ],

    'status' => [
        'enabled'  => 'La logistique est activée pour cette société',
        'disabled' => 'La logistique n’est pas activée pour cette société',
    ],

    'readiness' => [
        'label' => 'État de préparation',
        'ok'    => 'Tout ce dont la logistique a besoin est en place.',
    ],

    'fields' => [
        'require-pod-for-delivery'    => 'Exiger une preuve de livraison pour marquer une expédition comme livrée',
        'require-pod-photo'           => 'Exiger une photo avec la preuve de livraison',
        'stop-link-ttl-hours'         => 'Validité du lien d’arrêt (heures)',
        'stop-link-ttl-hours-help'    => 'Durée pendant laquelle un lien de preuve de livraison reste utilisable après sa création. Une durée plus courte est plus sûre : le lien est un identifiant et circule dans une URL.',
        'stop-link-rate-limit'        => 'Requêtes du lien d’arrêt par minute',
        'stop-link-rate-limit-help'   => 'Par lien et par minute. Laissez vide pour utiliser la valeur par défaut. Augmentez-la uniquement si l’accès est refusé à vos chauffeurs.',
        'capture-driver-on-pod'       => 'Enregistrer le chauffeur sur les preuves de livraison',
        'capture-driver-on-pod-help'  => 'Récupère le chauffeur du trajet de l’arrêt afin que la preuve indique qui était présent sur le lieu de livraison.',
        'capture-recipient-id'        => 'Demander l’identifiant du destinataire',
        'capture-recipient-id-help'   => 'Ajoute un champ d’identification obligatoire lors de la saisie de la preuve. Ne recueillez cette donnée que si vous avez une raison de le faire.',
        'default-service-type'        => 'Type de service par défaut',
        'capacity-check'              => 'Contrôle de la capacité du véhicule',
        'overdue-grace-minutes'       => 'En retard après (minutes suivant l’heure prévue)',
        'free-waiting-minutes'        => 'Temps d’attente gratuit à un arrêt (minutes)',
        'free-waiting-minutes-helper' => 'Au-delà, des frais d’attente sont suggérés. Ils ne sont jamais ajoutés automatiquement.',
        'invoice-journal'             => 'Journal des factures clients',
        'bill-journal'                => 'Journal des factures fournisseurs',
        'default-expense-account'     => 'Compte de dépenses par défaut',
        'expense-approval-required'   => 'Les dépenses doivent être approuvées avant facturation',
        'telematics-provider'         => 'Plateforme télématique',
        'telematics-provider-helper'  => 'La plateforme de suivi GPS utilisée par cette société. Laissez vide si elle n’en utilise aucune.',
        'telematics-server'           => 'URL du serveur',
        'telematics-server-helper'    => 'URL de base de votre serveur télématique.',
        'telematics-node'             => 'Nœud',
        'telematics-node-helper'      => 'PILOT uniquement. Laissez à 1 sauf si votre compte utilise un autre nœud.',
        'telematics-username'         => 'Identifiant',
        'telematics-password'         => 'Mot de passe',
    ],

    'actions' => [
        'save' => 'Enregistrer',

        'enable' => [
            'label'                     => 'Activer la logistique',
            'heading'                   => 'Activer la logistique pour cette société ?',
            'description'               => 'Les menus et enregistrements de logistique deviennent accessibles aux utilisateurs de cette société qui disposent des autorisations de logistique.',
            'description-with-problems' => 'La logistique peut être activée, mais certaines fonctions resteront indisponibles tant que les problèmes suivants ne seront pas corrigés : :problems',
            'notification'              => 'Logistique activée',
        ],

        'disable' => [
            'label'        => 'Désactiver la logistique',
            'heading'      => 'Désactiver la logistique pour cette société ?',
            'description'  => 'La logistique est masquée et aucun nouvel enregistrement ne peut être créé pour cette société. Les données existantes sont conservées et une nouvelle activation rétablit l’accès.',
            'notification' => 'Logistique désactivée',
        ],

        'telematics-sync' => [
            'label'        => 'Synchroniser la flotte PILOT',
            'heading'      => 'Synchroniser la flotte depuis PILOT ?',
            'description'  => 'Les véhicules trouvés dans PILOT seront créés ou mis à jour dans la flotte de cette société.',
            'notification' => ':created créés, :updated mis à jour, :skipped ignorés.',
            'error'        => 'Échec de la synchronisation PILOT',
        ],
    ],

    'notifications' => [
        'saved' => 'Paramètres enregistrés',
    ],

    'fleet' => [
        'section'               => 'Utilisation de la flotte',
        'description'           => 'Ce que fait l’expédition avec un véhicule immobilisé, et le temps de travail auquel les indicateurs de flotte sont comparés.',
        'off-road-check'        => 'Véhicule immobilisé',
        'off-road-check-help'   => 'Un avertissement laisse partir le trajet ; un refus le bloque jusqu’à la remise en service du véhicule.',
        'document-check'        => 'Documents de véhicule ou de chauffeur expirés',
        'document-check-help'   => 'Un avertissement laisse partir le voyage ; un refus le bloque jusqu’au renouvellement du document. Les documents qui expirent bientôt avertissent toujours.',
        'working-days-per-week' => 'Jours travaillés par semaine',
        'working-hours-per-day' => 'Heures travaillées par jour',
    ],

    'notifications-section' => [
        'section'     => 'Notifications aux clients',
        'description' => 'Prévenir les clients par e-mail ou SMS lorsqu’une expédition est en route, en cours de livraison, livrée ou n’a pas pu être livrée. Chaque message contient un lien de suivi.',
        'email'       => 'Envoyer un e-mail aux clients',
        'sms'         => 'Envoyer un SMS aux clients',
        'sms-help'    => 'Envoyé uniquement par le fournisseur SMS propre à cette société, configuré par le support DEKA sous E-mail et SMS sur la société. Sans fournisseur, aucun SMS n’est envoyé.',
    ],
];
