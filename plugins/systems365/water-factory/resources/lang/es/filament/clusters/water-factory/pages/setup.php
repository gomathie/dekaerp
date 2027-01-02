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

    'fields' => [
        'sachet-price'    => 'Precio de venta de una bolsa',
        'film-cost'       => 'Costo de 1 kg de film',
        'packing-cost'    => 'Costo de una bolsa de empaque',
        'label-cost'      => 'Costo de una etiqueta',
        'film-kg-per-bag' => 'Film por bolsa (kg)',
        'packing-per-bag' => 'Bolsas de empaque por bolsa',
        'labels-per-bag'  => 'Etiquetas por bolsa',
    ],

    'actions' => [
        'create' => [
            'label'        => 'Crear productos iniciales',
            'heading'      => '¿Crear los productos iniciales para esta empresa?',
            'description'  => 'Añade la bolsa de sachet, el film, la bolsa de empaque y la etiqueta si aún no existen. También crea la receta de la bolsa y rellena los precios dados que sigan vacíos.',
            'notification' => 'Los productos iniciales están listos',
        ],
    ],
];
