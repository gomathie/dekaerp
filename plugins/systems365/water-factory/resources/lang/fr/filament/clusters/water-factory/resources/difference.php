<?php

return [
    'model'      => 'Écart',
    'navigation' => [
        'title' => 'Écarts',
    ],
    'columns' => [
        'kind'       => 'Quoi',
        'quantity'   => 'Quantité',
        'amount'     => 'Montant',
        'state'      => 'Statut',
        'opened'     => 'Constaté',
        'decided-by' => 'Décidé par',
        'reason'     => 'Motif',
        'charged'    => 'Imputé à',
    ],
    'actions' => [
        'decide' => [
            'label'        => 'Décider',
            'decision'     => 'Décision',
            'write-off'    => 'Passer en perte',
            'charge'       => 'Imputer à une personne',
            'person'       => 'Personne',
            'notification' => 'Décision enregistrée.',
        ],
    ],
];
