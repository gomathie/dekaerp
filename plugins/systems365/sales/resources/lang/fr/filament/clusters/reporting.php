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
        'average'    => 'Moyenne',
        'columns'    => [
            'product'        => 'Produit',
            'category'       => 'Catégorie',
            'order'          => 'Commande ou facture',
            'date'           => 'Date',
            'customer'       => 'Client',
            'sku'            => 'Référence',
            'country'        => 'Pays',
            'unit-price'     => 'Prix unitaire',
            'quantity'       => 'Quantité',
            'untaxed'        => 'Hors taxes',
            'cost'           => 'Coût',
            'gross-margin'   => 'Marge brute',
            'margin-percent' => 'Marge %',
            'none'           => 'Sans produit',
        ],
        'groups' => [
            'month'    => 'Mois',
            'product'  => 'Produit',
            'category' => 'Catégorie',
        ],
        'stock' => [
            'heading'     => 'Stock et mois prochain',
            'description' => 'Pour chaque produit vendu dans cette vue : la quantité vendue, le stock actuel, la prévision suggérée pour le mois prochain (moyenne mensuelle des trois derniers mois complets, arrondie au supérieur) et votre propre prévision, si vous en avez saisi une.',
            'product'     => 'Produit',
            'sold'        => 'Vendu',
            'on-hand'     => 'En stock',
            'suggested'   => 'Suggérée (mois prochain)',
            'forecast'    => 'Votre prévision (mois prochain)',
        ],
        'forecast' => [
            'action'     => 'Saisir une prévision',
            'product'    => 'Produit',
            'month'      => 'Mois',
            'quantity'   => 'Quantité prévue',
            'saved'      => 'Prévision enregistrée',
            'invalid'    => 'Choisissez ce mois-ci ou l’un des six suivants, et une quantité positive ou nulle.',
            'suggestion' => 'Suggestion : :quantity (moyenne des trois derniers mois complets, arrondie au supérieur). Gardez-la ou saisissez la vôtre.',
            'all'        => [
                'action'      => 'Prévoir tous les produits',
                'description' => 'Chaque produit vendu au cours des trois derniers mois complets reçoit sa prévision suggérée pour le mois choisi. Les prévisions déjà saisies pour ce mois sont conservées.',
                'done'        => 'Prévision enregistrée pour :count produits',
                'kept'        => 'Conservé :count prévisions déjà saisies pour ce mois.',
            ],
        ],
        'filters' => [
            'from'  => 'Du',
            'until' => 'Au',
        ],
    ],
];
