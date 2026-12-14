<?php

return [
    'modules' => [
        'title'       => 'Plugins',
        'description' => 'Which installed plugins this company is entitled to. The same grants are managed from the Companies action on the Plugins page; enforcement is applied per plugin as it is rolled out.',
    ],

    'list' => [
        'modules' => 'Módulos',
        'count'   => ':count de :total',
    ],

    'page' => [
        'heading'            => 'Módulos',
        'description'        => 'Active o desactive un módulo solo para esta empresa. Un módulo que otro necesita sigue activo.',
        'change'             => 'Cambiar módulos',
        'change-description' => 'Marque los módulos que esta empresa puede usar.',
        'saved'              => 'Módulos guardados',
        'switch-on'          => 'Ya disponible: :modules. Cada uno sigue desactivado hasta que se active en su propia página de Ajustes, trabajando en esta empresa.',
        'on'                 => 'Activados',
        'off'                => 'Desactivados',
        'none'               => 'Ninguno',
        'card-title'         => ':count de :total activados',
        'card-cta'           => 'Cambiar módulos',
    ],
];
