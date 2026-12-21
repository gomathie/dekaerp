<?php

return [
    'model'      => 'Journée d\'usine',
    'navigation' => [
        'title' => 'Journées d\'usine',
    ],
    'columns' => [
        'date'          => 'Jour',
        'opening'       => 'Ouverture',
        'produced'      => 'Produit',
        'loaded-gate'   => 'Chargé au portail',
        'loaded-trucks' => 'Chargé sur camions',
        'expected'      => 'Attendu au sol',
        'counted'       => 'Compté au sol',
        'variance'      => 'Écart',
    ],
    'actions' => [
        'close' => [
            'label'        => 'Clôturer la journée',
            'figures'      => 'La journée jusqu\'ici',
            'notification' => 'Journée clôturée.',
            'difference'   => 'Journée clôturée. Le compte diffère de :variance sacs ; c\'est sur la liste des écarts.',
        ],
    ],
];
