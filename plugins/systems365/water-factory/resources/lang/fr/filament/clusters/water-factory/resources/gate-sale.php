<?php

return [
    'model'      => 'Vente au portail',
    'navigation' => [
        'title' => 'Ventes au portail',
    ],
    'columns' => [
        'date'      => 'Date',
        'customer'  => 'Client',
        'vehicle'   => 'Véhicule',
        'sold'      => 'Sacs vendus',
        'loaded'    => 'Sacs chargés',
        'invoice'   => 'Facture',
        'on-credit' => 'À crédit',
    ],
    'filters' => [
        'to-load' => 'Encore à charger',
    ],
    'actions' => [
        'load' => [
            'label'        => 'Charger',
            'quantity'     => 'Sacs chargés maintenant',
            'notification' => ':quantity sacs chargés.',
            'below-stock'  => 'Plus a été chargé que le stock enregistré. Le lot le plus récent est passé sous zéro ; vérifiez les relevés d\'équipe.',
        ],
        'sell' => [
            'label'         => 'Vente au portail',
            'customer'      => 'Client',
            'customer-help' => 'Laissez vide pour un chauffeur de passage.',
            'driver'        => 'Chauffeur',
            'driver-help'   => 'Choisissez ou ajoutez le chauffeur. Le choisir remplit son client habituel.',
            'driver-phone'  => 'Téléphone du chauffeur',
            'product'       => 'Produit',
            'on-credit'     => 'À crédit',
            'paid-into'     => 'Payé sur',
            'notification'  => 'Vente enregistrée et facturée.',
        ],
    ],
];
