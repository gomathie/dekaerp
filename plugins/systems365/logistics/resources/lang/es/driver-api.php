<?php

// Driver phone API (2026-12-23).
return [
    'errors' => [
        'not-your-trip'    => 'Este viaje no es suyo.',
        'trip-closed'      => 'Este viaje está terminado o cancelado.',
        'stop-not-on-trip' => 'Esta parada no está en su viaje.',
        'no-vehicle'       => 'Este viaje no tiene vehículo.',
    ],
    'problem' => [
        'at'    => '(visto a las :time)',
        'note'  => 'Problema informado por el conductor (:kind): :description',
        'kinds' => [
            'breakdown' => 'Avería',
            'accident' => 'Accidente',
            'damage' => 'Daño',
            'delay' => 'Retraso',
            'road' => 'Problema en la vía',
            'other' => 'Otro',
        ],
    ],
];
