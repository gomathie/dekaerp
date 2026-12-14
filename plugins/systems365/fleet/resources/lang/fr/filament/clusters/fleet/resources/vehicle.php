<?php

return [
    'navigation' => [
        'title' => 'Véhicules',
    ],

    'form' => [
        'fields' => [
            'registration-no'            => 'Numéro d’immatriculation',
            'name'                       => 'Nom',
            'company'                    => 'Société',
            'vehicle-type'               => 'Type de véhicule',
            'ownership'                  => 'Propriété',
            'carrier'                    => 'Transporteur',
            'default-driver'             => 'Chauffeur par défaut',
            'equipment'                  => 'Équipement de maintenance',
            'telematics-device-ref'      => 'Référence du dispositif télématique',
            'telematics-agent-id'        => 'ID d’agent télématique',
            'telematics-agent-id-helper' => 'L’identifiant propre de ce véhicule sur la plateforme télématique, qui n’est pas l’IMEI du dispositif. PILOT l’appelle ID d’agent.',
            'capacity-kg'                => 'Capacité en poids',
            'capacity-m3'                => 'Capacité en volume',
            'is-active'                  => 'Actif',
            'is-bookable'                => 'Réservable',
            'is-bookable-helper'         => 'Le personnel peut demander ce véhicule dans Réserver un véhicule. Les véhicules venus de la plateforme GPS commencent décochés.',
        ],
    ],

    'table' => [
        'columns' => [
            'registration-no'       => 'Immatriculation',
            'name'                  => 'Nom',
            'ownership'             => 'Propriété',
            'vehicle-type'          => 'Type',
            'carrier'               => 'Transporteur',
            'capacity-kg'           => 'Capacité',
            'telematics-device-ref' => 'Télématique',
            'telematics-agent-id'   => 'Agent télématique',
            'company'               => 'Société',
            'is-active'             => 'Actif',
            'is-bookable'           => 'Réservable',
        ],

        'filters' => [
            'ownership'    => 'Propriété',
            'vehicle-type' => 'Type de véhicule',
        ],
    ],

    'infolist' => [
        'sections' => [
            'general'      => 'Véhicule',
            'capacity'     => 'Capacité',
            'integrations' => 'Intégrations',
        ],
    ],

    'actions' => [
        'import-maintenance-equipment' => [
            'label' => 'Importer depuis les équipements de Maintenance',

            'fields' => [
                'equipment' => 'Équipement',
            ],

            'notification' => [
                'title' => 'Importation des équipements de maintenance terminée',
                'body'  => ':created créés, :skipped ignorés.',
            ],
        ],
    ],

    'downtime' => [
        'section'            => 'Disponibilité',
        'road-status'        => 'Statut',
        'on-the-road'        => 'En service',
        'off-the-road-since' => 'Immobilisé depuis le :date (:reason)',
        'recent-periods'     => 'Immobilisations récentes',
        'no-periods'         => 'Jamais immobilisé',
        'starts-at'          => 'Du',
        'ends-at'            => 'Au',
        'still-off'          => 'Toujours immobilisé',
        'reason'             => 'Motif',
        'notes'              => 'Notes',
        'actions'            => [
            'off-the-road' => [
                'label'        => 'Immobiliser',
                'heading'      => 'Immobiliser ce véhicule',
                'description'  => 'Indiquez quand et pourquoi le véhicule est devenu inutilisable. Il compte contre la disponibilité jusqu’à sa remise en service.',
                'fields'       => [
                    'starts-at' => 'Immobilisé depuis',
                    'reason'    => 'Motif',
                    'notes'     => 'Notes',
                ],

                'notification' => 'Véhicule immobilisé',
            ],

            'back-in-service' => [
                'label'        => 'Remettre en service',
                'heading'      => 'Remettre ce véhicule en service',
                'fields'       => [
                    'ends-at' => 'Remis en service le',
                ],

                'notification' => 'Véhicule remis en service',
            ],
        ],
    ],
];
