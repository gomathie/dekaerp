<?php

return [
    'navigation' => [
        'title' => 'Tipos de vehículo',
    ],

    'form' => [
        'fields' => [
            'capacity-kg'     => 'Capacidad (peso)',
            'capacity-m3'     => 'Capacidad (volumen)',
            'is-trailer'      => 'Remolque',
            'is-trailer-help' => 'Un remolque no tiene motor. Se engancha a un viaje como capacidad adicional.',
        ],
    ],

    'table' => [
        'columns' => [
            'capacity-kg' => 'Capacidad (kg)',
            'capacity-m3' => 'Capacidad (m³)',
            'is-trailer'  => 'Remolque',
        ],
    ],
];
