<?php

return [
    'navigation' => [
        'title' => 'Catégories',
        'group' => 'Produits',
    ],

    'form' => [
        'sections' => [
            'inventory' => [
                'title' => 'Inventaire',

                'fieldsets' => [
                    'logistics' => [
                        'title' => 'Logistique',

                        'fields' => [
                            'routes' => 'Routes',
                        ],
                    ],
                ],
            ],
        ],
    ],

    'infolist' => [
        'sections' => [
            'inventory' => [
                'title' => 'Inventaire',

                'subsections' => [
                    'logistics' => [
                        'title' => 'Logistique',

                        'entries' => [
                            'routes'     => 'Routes de l\'entrepôt',
                            'route_name' => 'Nom de la route',
                        ],
                    ],
                ],
            ],
        ],
    ],

    'costing' => [
        'title'       => 'Valorisation',
        'cost-method' => 'Méthode de coût',
        'inherited'   => 'Comme la catégorie parente (coût moyen si aucune)',
        'help'        => 'Utilisée quand l’entreprise valorise le stock à chaque mouvement. Un changement s’applique dès le prochain mouvement : le stock en main devient le premier lot à son coût moyen actuel.',

        'methods' => [
            'average' => 'Coût moyen',
            'fifo'    => 'Premier entré, premier sorti (FIFO)',
        ],
    ],
];
