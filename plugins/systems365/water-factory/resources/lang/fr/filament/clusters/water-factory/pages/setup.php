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

    'fields' => [
        'sachet-price'    => 'Prix de vente d\'un sac',
        'film-cost'       => 'Coût d\'1 kg de film',
        'packing-cost'    => 'Coût d\'un sac d\'emballage',
        'label-cost'      => 'Coût d\'une étiquette',
        'film-kg-per-bag' => 'Film par sac (kg)',
        'packing-per-bag' => 'Sacs d\'emballage par sac',
        'labels-per-bag'  => 'Étiquettes par sac',
    ],

    'actions' => [
        'create' => [
            'label'        => 'Créer les produits de départ',
            'heading'      => 'Créer les produits de départ pour cette société ?',
            'description'  => 'Ajoute le sachet, le film, le sac d\'emballage et l\'étiquette s\'ils n\'existent pas encore. Crée aussi la recette du sac et remplit les prix donnés encore vides.',
            'notification' => 'Les produits de départ sont prêts',
        ],
    ],
];
