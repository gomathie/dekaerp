<?php

return [
    'navigation' => [
        'settings' => [
            'label' => 'Paramètres',
            'group' => 'Ventes',
        ],
    ],

    'documents' => [
        'title'                 => ':document N° #:name',
        'date'                  => 'Date du :document',
        'expiration-date'       => 'Date d\'expiration',
        'product'               => 'Produit',
        'quantity'              => 'Quantité',
        'unit'                  => 'Unité',
        'unit-price'            => 'Prix unitaire',
        'options'               => 'Options',
        'subtotal'              => 'Sous-total',
        'tax'                   => 'Taxe',
        'discount'              => 'Remise',
        'grand-total'           => 'Total général',
        'payment-information'   => 'Informations de paiement',
        'payment-communication' => 'Communication de paiement',
        'account-details'       => 'sur les détails de ce compte :',
    ],

    'return-credit-note' => [
        'title'  => 'Les articles retournés étaient déjà facturés',
        'body'   => 'La facture :invoice contient des articles de ce retour. Créer un avoir ?',
        'action' => 'Ouvrir la facture pour l\'avoir',
    ],
];
