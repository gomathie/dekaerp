<?php

return [
    'navigation' => [
        'title' => 'Configuration',
    ],

    'title' => 'Configuration',

    'sections' => [
        'products'             => 'Produits de départ',
        'products-description' => 'Crée le sachet, le film en kg, le sac d\'emballage et l\'étiquette pour cette société. Une seconde exécution n\'ajoute pas de copie.',
    ],

    'products' => [
        'sachet'  => 'Sachets finis',
        'film'    => 'Film',
        'packing' => 'Emballage',
        'label'   => 'Étiquettes',
    ],

    'actions' => [
        'create' => [
            'label'        => 'Créer les produits de départ',
            'heading'      => 'Créer les produits de départ pour cette société ?',
            'description'  => 'Ajoute le sachet, le film, le sac d\'emballage et l\'étiquette s\'ils n\'existent pas encore.',
            'notification' => 'Les produits de départ sont prêts',
        ],
    ],
];
