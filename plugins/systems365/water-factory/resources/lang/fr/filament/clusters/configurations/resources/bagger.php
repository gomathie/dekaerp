<?php

return [
    'navigation' => [
        'title' => 'Ensacheurs',
    ],

    'model' => 'Ensacheur',

    'form' => [
        'fields' => [
            'name'              => 'Nom',
            'phone'             => 'Téléphone',
            'pay-basis'         => 'Paie',
            'rate-per-bag'      => 'Tarif par sac',
            'rate-per-bag-help' => 'Payé pour chaque sac terminé, dans la devise de la société.',
        ],
    ],

    'table' => [
        'columns' => [
            'name'         => 'Nom',
            'phone'        => 'Téléphone',
            'pay-basis'    => 'Paie',
            'rate-per-bag' => 'Tarif par sac',
        ],

        'actions' => [
            'remove' => 'Retirer',
        ],
    ],
];
