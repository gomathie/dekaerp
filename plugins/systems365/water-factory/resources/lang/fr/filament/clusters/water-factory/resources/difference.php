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
        'undo' => [
            'label'        => 'Annuler la décision',
            'reason'       => 'Pourquoi la décision est-elle erronée ?',
            'notification' => 'Décision annulée. L\'écart est de nouveau ouvert.',
        ],
        'change' => [
            'label'        => 'Modifier la décision',
            'notification' => 'Décision modifiée.',
        ],
    ],
];
