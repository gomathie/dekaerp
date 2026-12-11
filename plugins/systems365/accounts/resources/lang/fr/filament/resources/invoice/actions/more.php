<?php

return [
    'menu' => 'Plus',

    'clone' => [
        'label'             => 'Dupliquer',
        'heading'           => 'Dupliquer cette facture ?',
        'description'       => 'Une nouvelle facture brouillon est créée avec le même client et les mêmes lignes, datée d\'aujourd\'hui au taux de change du jour. Rien n\'est comptabilisé.',
        'done'              => 'Facture brouillon créée. Vérifiez-la puis confirmez-la.',
        'refused'           => 'Vous ne pouvez pas créer de factures dans la société de cette facture.',
        'archived-customer' => 'Ce client a été archivé. Restaurez-le avant de dupliquer la facture.',
        'history'           => 'Créée comme copie de :number.',
    ],
];
