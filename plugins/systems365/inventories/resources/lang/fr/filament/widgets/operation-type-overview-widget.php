<?php

return [
    'tabs' => [
        'all'        => 'Tous',
        'receipts'   => 'Réceptions',
        'deliveries' => 'Bons de livraison',
        'internal'   => 'Transferts internes',
    ],

    'empty' => [
        'no-warehouse' => [
            'heading'     => 'Aucun entrepôt pour l\'instant',
            'description' => 'Les réceptions, livraisons et transferts partent d\'un entrepôt. Créez-en un et ils apparaîtront ici.',
            'action'      => 'Créer un entrepôt',
        ],

        'none' => [
            'heading'     => 'Rien à afficher ici',
            'description' => 'Aucun type d\'opération de ce genre n\'est configuré pour cette société.',
        ],
    ],
];
