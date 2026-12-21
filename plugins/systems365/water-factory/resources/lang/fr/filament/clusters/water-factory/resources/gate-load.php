<?php

return [
    'model'      => 'Chargement au portail',
    'navigation' => [
        'title' => 'Chargements au portail',
    ],
    'columns' => [
        'loaded-at'   => 'Chargé',
        'customer'    => 'Client',
        'driver'      => 'Chauffeur',
        'vehicle'     => 'Véhicule',
        'quantity'    => 'Sacs chargés',
        'invoice'     => 'Facture',
        'payment'     => 'Paiement',
        'below-stock' => 'Sous le stock',
    ],
    'filters' => [
        'waiting' => 'En attente de facture',
    ],
    'invoice-states' => [
        'waiting' => 'En attente de facture',
        'linked'  => 'Facturé',
    ],
    'payment-states' => [
        'unpaid'        => 'Impayé',
        'paid'          => 'Payé',
        'on_credit'     => 'À crédit',
        'with_security' => 'Chez la sécurité',
    ],
    'actions' => [
        'load-without-invoice' => [
            'label' => 'Charger sans facture',
            'notes' => 'Notes',
        ],
        'invoice' => [
            'label'        => 'Faire la facture',
            'notification' => 'Facture faite.',
        ],
    ],
    'reminder' => [
        'title' => 'Un chargement attend sa facture',
        'body'  => ':quantity sacs chargés pour :driver (:vehicle) sans facture. Ouvrez Chargements au portail pour la faire.',
    ],
];
