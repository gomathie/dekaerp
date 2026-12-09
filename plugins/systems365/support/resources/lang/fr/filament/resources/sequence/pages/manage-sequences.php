<?php

return [
    'header-actions' => [
        'create' => [
            'label' => 'Nouvelle séquence',

            'notification' => [
                'title' => 'Séquence créée',
                'body'  => 'La séquence a été créée avec succès.',
            ],
        ],

        'restart' => [
            'label'       => 'Numérotation des commandes',
            'heading'     => 'Numéros des commandes et des transferts',
            'description' => 'Les commandes de vente et d\'achat, les transferts, les mises au rebut et les ordres de fabrication portent l\'année dans leur numéro (SO-260412). Choisissez ce qui se passe chaque janvier. Les numéros déjà utilisés ne changent jamais.',

            'options' => [
                'restart'              => 'Recommencer à 0001 chaque janvier',
                'restart-description'  => 'SO-260412 cette année, SO-270001 l\'année prochaine.',
                'continue'             => 'Continuer à compter',
                'continue-description' => 'SO-260412 cette année, SO-270413 l\'année prochaine.',
            ],

            'notification' => 'Numérotation des commandes enregistrée.',
            'refused'      => 'Vous ne pouvez pas modifier la numérotation de cette société.',
        ],
    ],
];
