<?php

return [
    'navigation' => [
        'title' => 'Clôture',
    ],
    'title' => 'Clôturer un trajet',
    'fields' => [
        'trip'      => 'Trajet',
        'invoice'   => 'Facture',
        'method'    => 'Mode',
        'amount'    => 'Montant',
        'reference' => 'Référence Mobile Money',
        'counted'   => 'Caisse comptée',
        'key'       => 'Clé de soumission',
    ],
    'methods' => [
        'cash'   => 'Espèces',
        'momo'   => 'Mobile Money',
        'credit' => 'Crédit',
    ],
    'actions' => [
        'close' => 'Clôturer le trajet',
    ],
    'notifications' => [
        'closed' => 'Le trajet a été clôturé.',
    ],
];
