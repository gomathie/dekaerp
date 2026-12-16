<?php

return [
    'fields' => [
        'trailer'      => 'Remolque',
        'trailer-help' => 'Opcional. Su capacidad se suma a la del vehículo.',
        'loading-dock' => 'Muelle de carga',
    ],

    'refusals' => [
        'vehicle-is-trailer' => ':vehicle es un remolque. Elija un vehículo que circule y añada el remolque aparte.',
        'not-a-trailer'      => 'El remolque elegido no es un remolque activo de esta empresa.',
    ],
];
