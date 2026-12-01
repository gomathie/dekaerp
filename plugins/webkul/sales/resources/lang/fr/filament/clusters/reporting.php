<?php

return [
    'navigation'      => 'Rapports',
    'export-complete' => 'Votre export des ventes est prêt : :count lignes.',

    'analysis' => [
        'title'      => 'Analyse des ventes',
        'subheading' => 'Commandes confirmées et factures sans commande, en devise de la société. Regroupez par client, vendeur ou mois pour voir les totaux.',
        'export'     => 'Exporter vers Excel',
        'sum'        => 'Total',
        'columns'    => [
            'reference'   => 'Commande',
            'date'        => 'Date',
            'customer'    => 'Client',
            'salesperson' => 'Vendeur',
            'untaxed'     => 'Hors taxes',
            'total'       => 'Total',
        ],
        'groups' => [
            'customer'    => 'Client',
            'salesperson' => 'Vendeur',
            'month'       => 'Mois',
        ],
        'filters' => [
            'from'  => 'Du',
            'until' => 'Au',
        ],
    ],

    'by-product' => [
        'title'      => 'Ventes par produit',
        'subheading' => 'Lignes des commandes confirmées et des factures sans commande, en devise de la société. Regroupez par produit ou catégorie pour voir les quantités et les totaux.',
        'export'     => 'Exporter vers Excel',
        'sum'        => 'Total',
        'columns'    => [
            'product'    => 'Produit',
            'category'   => 'Catégorie',
            'order'      => 'Commande ou facture',
            'date'       => 'Date',
            'customer'   => 'Client',
            'sku'        => 'Référence',
            'country'    => 'Pays',
            'unit-price' => 'Prix unitaire',
            'quantity'   => 'Quantité',
            'untaxed'    => 'Hors taxes',
            'none'       => 'Sans produit',
        ],
        'groups' => [
            'month'    => 'Mois',
            'product'  => 'Produit',
            'category' => 'Catégorie',
        ],
        'stock' => [
            'heading'     => 'Stock et mois prochain',
            'description' => 'Pour chaque produit vendu dans cette vue : la quantité vendue, le stock actuel et la moyenne vendue par mois sur les trois derniers mois complets, comme estimation pour le mois prochain.',
            'product'     => 'Produit',
            'sold'        => 'Vendu',
            'on-hand'     => 'En stock',
            'average'     => 'Moyenne mensuelle (3 derniers mois)',
        ],
        'filters' => [
            'from'  => 'Du',
            'until' => 'Au',
        ],
    ],
];
