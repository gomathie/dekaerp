<?php

return [
    'navigation' => [
        'documents' => 'Documents',
        'fuel'      => 'Carnet de carburant',
        'services'  => 'Carnet d’entretien',
    ],

    'models' => [
        'document'      => 'Document',
        'fuel-entry'    => 'Plein',
        'service-entry' => 'Entretien',
    ],

    'fields' => [
        'subject'           => 'Pour',
        'subject-vehicle'   => 'Véhicule',
        'subject-driver'    => 'Chauffeur',
        'vehicle'           => 'Véhicule',
        'driver'            => 'Chauffeur',
        'type'              => 'Type',
        'number'            => 'Numéro',
        'issued-at'         => 'Délivré ou début',
        'expires-at'        => 'Expire ou fin',
        'expires-at-helper' => 'Laissez vide s’il n’expire pas.',
        'file'              => 'Scan ou photo',
        'open-file'         => 'Ouvrir',
        'notes'             => 'Notes',
        'contract'          => 'Coût du contrat',
        'contract-helper'   => 'Pour un leasing, une location ou une assurance payée chaque mois ou chaque année. Si l’entreprise utilise la Logistique, chaque période est enregistrée comme dépense du véhicule.',
        'recurring-amount'  => 'Montant par période',
        'period'            => 'Chaque',
        'company'           => 'Entreprise',
        'filled-at'         => 'Date du plein',
        'fuel-type'         => 'Carburant',
        'litres'            => 'Litres',
        'amount'            => 'Montant payé',
        'odometer'          => 'Compteur (km)',
        'odometer-helper'   => 'Le relevé du tableau de bord. Il ne peut pas être inférieur au dernier relevé.',
        'station'           => 'Station',
        'receipt'           => 'Reçu',
        'co2'               => 'CO2 (kg)',
        'consumption'       => 'L/100 km',
        'consumption-help'  => 'Litres mis depuis le dernier plein avec relevé du compteur, pour 100 km. Exact quand les deux pleins étaient complets.',
        'expense'           => 'Enregistré en dépense',
        'serviced-at'       => 'Date',
        'description'       => 'Travaux effectués',
        'vendor'            => 'Garage',
        'started-at'        => 'Du',
        'ended-at'          => 'Au',
        'planned'           => 'Prévu',
        'trip'              => 'Voyage',
    ],

    'status' => [
        'expired'   => 'Expiré',
        'expiring'  => 'Expire bientôt',
        'valid'     => 'Valide',
        'no-expiry' => 'N’expire pas',
    ],

    'filters' => [
        'attention' => 'À traiter',
    ],

    'widget' => [
        'expired'              => 'Documents expirés',
        'expired-description'  => 'Pas encore remplacés par un plus récent',
        'expiring'             => 'Expirent bientôt',
        'expiring-description' => 'Dans le délai d’alerte des paramètres de la Flotte',
        'missing'              => 'Aucun document',
        'missing-description'  => 'Véhicules et chauffeurs actifs sans document',
    ],

    'overview' => [
        'expired'  => '{1} :count document de véhicule ou de chauffeur expiré|[2,*] :count documents de véhicule ou de chauffeur expirés',
        'expiring' => '{1} :count document de véhicule ou de chauffeur expire bientôt|[2,*] :count documents de véhicule ou de chauffeur expirent bientôt',
    ],

    'checker' => [
        'expired'  => ':subject : :type expiré le :date.',
        'expiring' => ':subject : :type expire le :date.',
        'vehicle'  => 'Véhicule :name',
        'driver'   => 'Chauffeur :name',
    ],

    'assignments' => [
        'title'       => 'Chauffeurs',
        'current'     => 'Chauffeur actuel',
        'nobody'      => 'Personne n’est affecté',
        'assign'      => 'Affecter un chauffeur',
        'plan'        => 'Prévoir un chauffeur',
        'from'        => 'Prend le relais le',
        'start'       => 'Commencer maintenant',
        'end'         => 'Terminer',
        'planned'     => 'Prévu',
        'on-the-road' => 'Conduit encore',
        'saved'       => 'Historique des chauffeurs enregistré',
    ],

    'odometer' => [
        'title'   => 'Compteur et chauffeur',
        'empty'   => 'Aucun relevé de compteur pour l’instant.',
        'at'      => 'Quand',
        'source'  => 'Source',
        'sources' => [
            'fuel'    => 'Plein',
            'service' => 'Entretien',
            'booking' => 'Réservation',
            'trip'    => 'Voyage',
        ],
    ],

    'settings' => [
        'section'           => 'Documents',
        'alert-days'        => 'Alerter avant l’expiration (jours)',
        'alert-days-helper' => 'Un document qui expire dans ce nombre de jours apparaît comme expirant bientôt.',
    ],

    'errors' => [
        'document-one-subject'          => 'Choisissez un véhicule ou un chauffeur pour ce document.',
        'document-type-mismatch'        => 'Ce type de document ne correspond pas à ce véhicule ou à ce chauffeur.',
        'document-expires-before-issue' => 'La date d’expiration ne peut pas précéder la date de délivrance.',
        'contract-not-allowed'          => 'Vous ne pouvez pas saisir ni modifier les montants de contrat.',
        'contract-amount'               => 'Le montant par période doit être supérieur à zéro.',
        'contract-period'               => 'Choisissez la fréquence de paiement du contrat.',
        'file-type'                     => 'Envoyez un fichier PDF, JPEG, PNG ou WebP de 10 Mo au maximum.',
        'assignment-open'               => ':driver conduit encore ce véhicule. Terminez d’abord cette affectation.',
        'assignment-ends-before-start'  => 'La fin ne peut pas précéder le début.',
        'assignment-future'             => 'Ce moment est dans le futur. Utilisez Prévoir un chauffeur pour un chauffeur à venir.',
        'other-company'                 => 'Cet enregistrement appartient à une entreprise dans laquelle vous ne travaillez pas.',
        'vehicle-required'              => 'Choisissez d’abord un véhicule.',
        'fuel-type'                     => 'Choisissez le carburant.',
        'service-description'           => 'Décrivez les travaux effectués.',
        'date-in-future'                => 'La date ne peut pas être dans le futur.',
        'number'                        => 'Saisissez un nombre d’au moins :min.',
        'odometer-invalid'              => 'Saisissez un relevé de compteur valide en km.',
        'odometer-lower'                => 'Le relevé de :reading km est inférieur au dernier relevé, :last km le :date (:source). Vérifiez le chiffre.',
        'cost-has-expense'              => 'Cette saisie est enregistrée comme dépense de Logistique, elle ne peut donc pas être supprimée ici.',
    ],

    'enums' => [
        'document-type' => [
            'insurance'      => 'Assurance',
            'roadworthiness' => 'Contrôle technique',
            'permit'         => 'Permis d’exploitation',
            'contract'       => 'Contrat de leasing ou de location',
            'other'          => 'Autre',
            'licence'        => 'Permis de conduire',
            'medical'        => 'Certificat médical',
        ],
        'contract-period' => [
            'monthly' => 'Mois',
            'yearly'  => 'Année',
        ],
        'fuel-type' => [
            'diesel' => 'Diesel',
            'petrol' => 'Essence',
            'lpg'    => 'GPL',
        ],
    ],
];
