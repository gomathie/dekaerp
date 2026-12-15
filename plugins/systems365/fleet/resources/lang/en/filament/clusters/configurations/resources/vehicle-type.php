<?php

return [
    'navigation' => [
        'title' => 'Vehicle Types',
    ],

    'form' => [
        'fields' => [
            'capacity-kg'     => 'Capacity (weight)',
            'capacity-m3'     => 'Capacity (volume)',
            'is-trailer'      => 'Trailer',
            'is-trailer-help' => 'A trailer has no engine. It is hitched to a trip as extra capacity.',
        ],
    ],

    'table' => [
        'columns' => [
            'capacity-kg' => 'Capacity (kg)',
            'capacity-m3' => 'Capacity (m³)',
            'is-trailer'  => 'Trailer',
        ],
    ],
];
