<?php

return [
    'navigation' => [
        'title' => 'Réservations de véhicules',
    ],
    'empty' => [
        'heading'     => 'Aucune réservation de véhicule pour l\'instant',
        'description' => 'Réservez un véhicule et il apparaîtra ici.',
    ],
    'table' => [
        'vehicle'       => 'Véhicule',
        'requester'     => 'Demandé par',
        'driver'        => 'Chauffeur',
        'driver-needed' => 'Chauffeur demandé',
        'starts-at'     => 'Du',
        'ends-at'       => 'Au',
        'purpose'       => 'Usage',
        'state'         => 'Statut',
        'distance'      => 'Distance',
        'damage'        => 'Dommage',
    ],
    'notices' => [
        'requested' => [
            'title' => 'Réservation de véhicule à examiner',
            'body'  => ':requester demande :vehicle du :from au :until.',
        ],
        'approved' => [
            'title' => 'Réservation de véhicule approuvée',
            'body'  => 'Votre réservation de :vehicle du :from au :until est approuvée.',
        ],
        'refused' => [
            'title' => 'Réservation de véhicule refusée',
            'body'  => 'Votre réservation de :vehicle du :from au :until a été refusée.',
        ],
        'cancelled' => [
            'title' => 'Réservation de véhicule annulée',
            'body'  => 'Votre réservation de :vehicle du :from au :until a été annulée.',
        ],
        'no-show' => [
            'title' => 'Réservation de véhicule non honorée',
            'body'  => 'Votre réservation de :vehicle à partir du :from n’a pas été retirée et a été libérée.',
        ],
        'late' => [
            'title' => 'Véhicule non restitué à temps',
            'body'  => ':vehicle, réservé par :requester jusqu’au :until, n’a pas été restitué.',
        ],
        'rescheduled' => [
            'title' => 'Réservation de véhicule déplacée',
            'body'  => 'Votre réservation de :vehicle va désormais du :from au :until.',
        ],
        'damaged' => [
            'title' => 'Dommage signalé sur un véhicule',
            'body'  => ':requester a signalé un dommage sur :vehicle au retour.',
        ],
        'driver-assigned' => [
            'title' => 'Chauffeur affecté à une réservation de véhicule',
            'body'  => 'Vous conduisez :requester dans :vehicle du :from au :until.',
        ],
    ],
    'form' => [
        'fields' => [
            'starts-at'           => 'Du',
            'ends-at'             => 'Au',
            'purpose'             => 'Motif',
            'destination'         => 'Destination',
            'reason'              => 'Raison',
            'needs-driver'        => 'J’ai besoin d’un chauffeur',
            'needs-driver-helper' => 'Laissez désactivé si vous conduisez. Il vous faut un permis valide ; si l’entreprise tient un registre des chauffeurs, le vôtre est vérifié.',
            'passengers'          => 'Passagers',
            'vehicle'             => 'Véhicule',
            'vehicle-helper'      => 'Seuls les véhicules libres pendant toute la période sont proposés.',
            'vehicle-none'        => 'Choisissez d’abord les dates. Aucun véhicule proposé : aucun n’est libre pendant cette période.',
        ],
    ],
    'create' => [
        'title'    => 'Réserver un véhicule',
        'sent'     => 'Demande envoyée. Vous serez prévenu de la décision.',
        'approved' => 'Réservation approuvée.',
    ],
    'tabs' => [
        'mine'   => 'Mes réservations',
        'review' => 'À examiner',
        'all'    => 'Toutes les réservations',
    ],
    'actions' => [
        'approve' => [
            'label'         => 'Approuver',
            'heading'       => 'Approuver cette réservation',
            'note'          => 'Note au demandeur (facultatif)',
            'driver'        => 'Chauffeur',
            'driver-helper' => 'Facultatif. Seuls les chauffeurs libres pendant toute la réservation sont proposés.',
            'done'          => 'Réservation approuvée.',
        ],
        'change-driver' => [
            'label'   => 'Changer de chauffeur',
            'heading' => 'Changer le chauffeur',
            'helper'  => 'Laissez vide pour retirer le chauffeur. Seuls les chauffeurs libres pendant toute la réservation sont listés.',
            'done'    => 'Chauffeur mis à jour.',
        ],
        'refuse' => [
            'label'   => 'Refuser',
            'heading' => 'Refuser cette réservation',
            'reason'  => 'Raison (envoyée au demandeur)',
            'done'    => 'Réservation refusée.',
        ],
        'cancel' => [
            'label'   => 'Annuler la réservation',
            'heading' => 'Annuler cette réservation',
            'reason'  => 'Raison (envoyée au demandeur)',
            'done'    => 'Réservation annulée.',
        ],
        'pick-up' => [
            'label'   => 'Retirer',
            'heading' => 'Retirer le véhicule',
            'done'    => 'Véhicule retiré.',
        ],
        'return' => [
            'label'   => 'Restituer',
            'heading' => 'Restituer le véhicule',
            'damage'  => 'Quelque chose est-il endommagé ?',
            'note'    => 'Note (obligatoire en cas de dommage)',
            'done'    => 'Véhicule restitué.',
        ],
        'odometer' => 'Compteur kilométrique',
        'photos'   => 'Photos',
        'fuel'     => 'Niveau de carburant',
    ],
    'vehicle' => [
        'book' => 'Réserver ce véhicule',
        'tab'  => 'Réservations',
    ],
    'maintenance' => [
        'name' => 'Dommage signalé au retour de :vehicle',
    ],
    'mail' => [
        'open' => 'Ouvrir les réservations de véhicules',
    ],
    'calendar' => [
        'title' => 'Calendrier',
        'list'  => 'Liste',
        'moved' => 'Réservation déplacée.',
    ],
];
