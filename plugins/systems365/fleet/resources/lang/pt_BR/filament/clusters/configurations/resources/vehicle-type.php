<?php

return [
    'navigation' => [
        'title' => 'Tipos de veículo',
    ],

    'form' => [
        'fields' => [
            'capacity-kg'     => 'Capacidade (peso)',
            'capacity-m3'     => 'Capacidade (volume)',
            'is-trailer'      => 'Reboque',
            'is-trailer-help' => 'Um reboque não tem motor. É engatado a uma viagem como capacidade extra.',
        ],
    ],

    'table' => [
        'columns' => [
            'capacity-kg' => 'Capacidade (kg)',
            'capacity-m3' => 'Capacidade (m³)',
            'is-trailer'  => 'Reboque',
        ],
    ],
];
