<?php

return [
    'tabs' => [
        'overview' => 'Aperçu',
        'details'  => 'Détails',
        'billing'  => 'Formule et facturation',
        'modules'  => 'Modules',
        'people'   => 'Utilisateurs et connexions',
        'money'    => 'Argent',
        'branches' => 'Succursales',
    ],
    'chips' => [
        'active'          => 'Active',
        'inactive'        => 'Inactive',
        'commercial'      => 'Commerciale',
        'test'            => 'Test',
        'seats-unlimited' => ':used places utilisées · sans limite',
        'seats'           => ':used sur :limit places utilisées',
    ],
    'cards' => [
        'users' => [
            'heading'   => 'Utilisateurs et connexions',
            'title'     => ':users utilisateurs, :admins administrateurs',
            'body'      => ':names administrent cette entreprise.',
            'body-none' => 'Pas encore d\'administrateur.',
            'cta'       => 'Gérer les utilisateurs',
        ],
        'setup' => [
            'heading'       => 'Mise en place',
            'cta'           => 'Corriger',
            'administrator' => [
                'title' => 'Pas encore d\'administrateur',
                'body'  => 'Personne ne peut se connecter pour gérer cette entreprise. Ajoutez un administrateur.',
            ],
            'logo' => [
                'title' => 'Logo manquant',
                'body'  => 'Les factures et commandes s\'impriment sans logo tant qu\'il n\'est pas ajouté.',
            ],
            'ready' => [
                'title' => 'Prête',
                'body'  => 'Un administrateur peut se connecter et les documents portent le logo.',
            ],
        ],
    ],
    'money' => [
        'title'     => 'Devises',
        'default'   => 'Devise par défaut',
        'permitted' => 'Devises sur les documents',
    ],
];
