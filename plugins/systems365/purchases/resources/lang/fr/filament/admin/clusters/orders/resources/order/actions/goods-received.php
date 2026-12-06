<?php

return [
    'label'       => 'Marchandises reçues',
    'description' => 'Marquer toutes les réceptions ouvertes de cette commande comme reçues. Le stock augmente aussitôt.',
    'on-confirm'  => 'Marchandises reçues maintenant (le stock augmente aussitôt)',
    'success'     => 'Marchandises reçues. Le stock est à jour.',

    'partial' => [
        'title' => 'Certaines réceptions restent ouvertes',
        'body'  => 'Ces réceptions demandent encore un détail, comme un numéro de lot ou de série, avant d\'être reçues : :receipts.',
    ],

    'errors' => [
        'not-confirmed' => 'Confirmez la commande avant d\'en recevoir les marchandises.',
        'not-allowed'   => 'Vous ne pouvez pas modifier ce bon de commande.',
    ],
];
