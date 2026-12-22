<?php

return [
    'title'       => 'Tipo de negocio',
    'question'    => '¿Qué fabrica su empresa?',
    'description' => 'Esta elección prepara las pantallas necesarias. Elegir otra cosa después no desactiva nada.',
    'current'     => 'Su empresa fabrica',
    'actions'     => [
        'choose' => [
            'label'        => 'Cambiar',
            'helper'       => 'Los tipos que su plan no incluye aparecen en gris. Pida al soporte de DEKA que los añada.',
            'notification' => 'Guardado.',
        ],
    ],
    'types' => [
        'other' => 'Otra cosa',
    ],
    'errors' => [
        'other-company' => 'Solo puede cambiar su propia empresa.',
        'not-allowed'   => 'No puede hacer esto.',
        'unknown'       => 'Elija uno de los tipos de la lista.',
        'not-in-plan'   => 'Su plan no incluye esto. Pida al soporte de DEKA que lo añada.',
    ],
];
