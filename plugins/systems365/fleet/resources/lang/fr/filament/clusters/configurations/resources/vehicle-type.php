<?php

return [
    'navigation' => [
        'title' => 'Types de véhicule',
    ],

    'form' => [
        'fields' => [
            'capacity-kg'     => 'Capacité (poids)',
            'capacity-m3'     => 'Capacité (volume)',
            'is-trailer'      => 'Remorque',
            'is-trailer-help' => 'Une remorque n’a pas de moteur. Elle s’attelle à un trajet comme capacité en plus.',
        ],
    ],

    'table' => [
        'columns' => [
            'capacity-kg' => 'Capacité (kg)',
            'capacity-m3' => 'Capacité (m³)',
            'is-trailer'  => 'Remorque',
        ],
    ],
];
