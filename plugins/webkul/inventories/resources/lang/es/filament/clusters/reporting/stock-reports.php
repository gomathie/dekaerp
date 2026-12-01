<?php

return [
    'common' => [
        'product'         => 'Producto',
        'category'        => 'Categoría',
        'warehouse'       => 'Almacén',
        'on-hand'         => 'En existencia',
        'value'           => 'Valor al costo',
        'unit-cost'       => 'Costo unitario',
        'total'           => 'Total',
        'export'          => 'Exportar',
        'export-complete' => 'Su exportación de :count filas está lista.',
    ],

    'by-warehouse' => [
        'title'      => 'Existencias por almacén',
        'subheading' => 'Lo que tiene cada almacén, lo reservado para pedidos y lo disponible.',

        'columns' => [
            'reserved'  => 'Reservado',
            'available' => 'Disponible',
        ],
    ],

    'ageing' => [
        'title'      => 'Antigüedad del inventario',
        'subheading' => 'Cuánto tiempo lleva aquí el inventario, desde su llegada.',

        'columns' => [
            'age-0-30'    => '0–30 días',
            'age-31-60'   => '31–60 días',
            'age-61-90'   => '61–90 días',
            'age-over-90' => 'Más de 90 días',
            'oldest'      => 'Más antiguo desde',
        ],
    ],

    'slow-movers' => [
        'title'        => 'Productos de baja rotación',
        'subheading'   => 'Productos en existencia que no han salido a un cliente o a producción en el periodo elegido.',
        'never'        => 'Nunca',
        'period'       => 'Sin salida en :days días',
        'period-field' => 'Periodo',

        'columns' => [
            'last-out' => 'Última salida',
        ],
    ],

    'forecast' => [
        'title'      => 'Pronóstico de inventario',
        'subheading' => 'En existencia, más recepciones por llegar, menos entregas por salir.',
        'short-only' => 'Solo faltantes',

        'columns' => [
            'incoming' => 'Entradas',
            'outgoing' => 'Salidas',
            'forecast' => 'Pronóstico',
        ],
    ],
];
