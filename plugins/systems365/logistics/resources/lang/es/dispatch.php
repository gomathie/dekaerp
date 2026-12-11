<?php

return [
    'capacity' => [
        // Warnings, not refusals: the dispatch still goes ahead (D5).
        'weight' => 'Este viaje lleva :load kg, por encima de la capacidad de :capacity kg del vehículo.',
        'volume' => 'Este viaje lleva :load m³, por encima de la capacidad de :capacity m³ del vehículo.',
    ],

    'off-the-road' => 'El vehículo :vehicle está registrado fuera de servicio (:reason).',
];
