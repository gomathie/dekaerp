<?php

return [
    'navigation' => [
        'title' => 'Configuración',
    ],

    'title' => 'Configuración',

    'sections' => [
        'products'             => 'Productos iniciales',
        'products-description' => 'Crea la bolsa de sachet, el film en kg, la bolsa de empaque y la etiqueta para esta empresa. Una segunda ejecución no añade otra copia.',
    ],

    'products' => [
        'sachet'  => 'Bolsas terminadas',
        'film'    => 'Film',
        'packing' => 'Empaque',
        'label'   => 'Etiquetas',
    ],

    'actions' => [
        'create' => [
            'label'        => 'Crear productos iniciales',
            'heading'      => '¿Crear los productos iniciales para esta empresa?',
            'description'  => 'Añade la bolsa de sachet, el film, la bolsa de empaque y la etiqueta si aún no existen.',
            'notification' => 'Los productos iniciales están listos',
        ],
    ],
];
