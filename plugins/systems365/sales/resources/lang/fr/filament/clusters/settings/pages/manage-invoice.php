<?php

return [
    'title' => 'Facturation',

    'breadcrumb' => 'Facturation',

    'navigation' => [
        'title' => 'Facturation',
    ],

    'form' => [
        'invoice-policy' => [
            'label'      => 'Politique de facturation',
            'label-help' => 'Définissez comment les factures sont générées à partir des commandes clients.',
            'options'    => [
                'order'    => 'Générer la facture en fonction des quantités commandées',
                'delivery' => 'Générer la facture en fonction des quantités livrées',
            ],
        ],
    ],
];
