<?php

return [
    'navigation' => [
        'title' => 'Categorías',
        'group' => 'Productos',
    ],

    'form' => [
        'sections' => [
            'inventory' => [
                'title' => 'Inventario',

                'fieldsets' => [
                    'logistics' => [
                        'title' => 'Logística',

                        'fields' => [
                            'routes' => 'Rutas',
                        ],
                    ],
                ],
            ],
        ],
    ],

    'infolist' => [
        'sections' => [
            'inventory' => [
                'title' => 'Inventario',

                'subsections' => [
                    'logistics' => [
                        'title' => 'Logística',

                        'entries' => [
                            'routes'     => 'Rutas del almacén',
                            'route_name' => 'Nombre de la ruta',
                        ],
                    ],
                ],
            ],
        ],
    ],

    'costing' => [
        'title'       => 'Valoración',
        'cost-method' => 'Método de coste',
        'inherited'   => 'Igual que la categoría padre (coste promedio si no hay ninguna)',
        'help'        => 'Se usa cuando la empresa valora el inventario en cada movimiento. Un cambio se aplica desde el siguiente movimiento: las existencias pasan a ser el primer lote a su coste promedio actual.',

        'methods' => [
            'average' => 'Coste promedio',
            'fifo'    => 'Primero en entrar, primero en salir (FIFO)',
        ],
    ],
];
