<?php

return [
    'header-actions' => [
        'import' => [
            'label'          => 'Importer les numéros de lot ou de série',
            'heading'        => 'Importer les numéros de lot ou de série',
            'description'    => 'Choisissez une ligne suivie, puis collez des lignes ou importez un fichier CSV/XLS/XLSX de 2 Mio maximum. Maximum :max lignes. Les numéros existants sont conservés.',
            'submit'         => 'Importer les numéros',
            'line'           => 'Ligne de réception',
            'paste'          => 'Coller les lignes',
            'paste-help'     => 'Une ligne par numéro : number, quantity, expiration_date. L’en-tête est facultatif.',
            'file'           => 'Tableur',
            'template-csv'   => 'Télécharger le modèle CSV',
            'template-excel' => 'Télécharger le modèle Excel',
            'unreadable'     => 'Impossible de lire le fichier importé.',
            'title'          => 'Numéros importés',
            'success'        => ':count lignes importées pour :line. Quantité numérotée totale : :quantity :unit.',
            'over'           => 'Dépassement de réception : :over :unit au-dessus du prévu :planned :unit. La réception reste ouverte.',
        ],

        'print' => [
            'label' => 'Imprimer',
        ],

        'delete' => [
            'notification' => [
                'success' => [
                    'title' => 'Réception supprimée',
                    'body'  => 'La réception a été supprimée avec succès.',
                ],

                'error' => [
                    'title' => 'La réception n\'a pas pu être supprimée',
                    'body'  => 'La réception ne peut pas être supprimée car elle est actuellement utilisée.',
                ],
            ],
        ],
    ],
];
