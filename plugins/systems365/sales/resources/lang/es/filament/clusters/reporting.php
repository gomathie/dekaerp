<?php

return [
    'navigation'      => 'Informes',
    'export-complete' => 'Su exportación de ventas está lista: :count filas.',

    'analysis' => [
        'title'      => 'Análisis de ventas',
        'subheading' => 'Pedidos confirmados y facturas sin pedido, en la moneda de la empresa. Agrupe por cliente, vendedor o mes para ver los totales.',
        'export'     => 'Exportar a Excel',
        'sum'        => 'Total',
        'columns'    => [
            'reference'   => 'Pedido',
            'date'        => 'Fecha',
            'customer'    => 'Cliente',
            'salesperson' => 'Vendedor',
            'untaxed'     => 'Sin impuestos',
            'total'       => 'Total',
        ],
        'groups' => [
            'customer'    => 'Cliente',
            'salesperson' => 'Vendedor',
            'month'       => 'Mes',
        ],
        'filters' => [
            'from'  => 'Desde',
            'until' => 'Hasta',
        ],
    ],

    'by-product' => [
        'title'      => 'Ventas por producto',
        'subheading' => 'Líneas de pedidos confirmados y de facturas sin pedido, en la moneda de la empresa. Agrupe por producto o categoría para ver cantidades y totales.',
        'export'     => 'Exportar a Excel',
        'sum'        => 'Total',
        'average'    => 'Media',
        'columns'    => [
            'product'        => 'Producto',
            'category'       => 'Categoría',
            'order'          => 'Pedido o factura',
            'date'           => 'Fecha',
            'customer'       => 'Cliente',
            'sku'            => 'Referencia',
            'country'        => 'País',
            'unit-price'     => 'Precio unitario',
            'quantity'       => 'Cantidad',
            'untaxed'        => 'Sin impuestos',
            'cost'           => 'Costo',
            'gross-margin'   => 'Margen bruto',
            'margin-percent' => 'Margen %',
            'none'           => 'Sin producto',
        ],
        'groups' => [
            'month'    => 'Mes',
            'product'  => 'Producto',
            'category' => 'Categoría',
        ],
        'stock' => [
            'heading'     => 'Existencias y próximo mes',
            'description' => 'Para cada producto vendido en esta vista: cuántos se vendieron, cuántos hay en existencia, la previsión sugerida para el próximo mes (promedio mensual de los últimos tres meses completos, redondeado hacia arriba) y su propia previsión, si la ha indicado.',
            'product'     => 'Producto',
            'sold'        => 'Vendido',
            'on-hand'     => 'En existencia',
            'suggested'   => 'Sugerida (próximo mes)',
            'forecast'    => 'Su previsión (próximo mes)',
        ],
        'forecast' => [
            'action'     => 'Indicar previsión',
            'product'    => 'Producto',
            'month'      => 'Mes',
            'quantity'   => 'Cantidad prevista',
            'saved'      => 'Previsión guardada',
            'invalid'    => 'Elija este mes o uno de los seis siguientes, y una cantidad de cero o más.',
            'suggestion' => 'Sugerida: :quantity (promedio de los últimos tres meses completos, redondeado hacia arriba). Manténgala o escriba la suya.',
            'all'        => [
                'action'      => 'Prever todos los productos',
                'description' => 'Cada producto vendido en los últimos tres meses completos recibe su previsión sugerida para el mes elegido. Las previsiones ya fijadas para ese mes se conservan.',
                'done'        => 'Previsión fijada para :count productos',
                'kept'        => 'Se conservaron :count previsiones ya fijadas para ese mes.',
            ],
        ],
        'filters' => [
            'from'  => 'Desde',
            'until' => 'Hasta',
        ],
    ],
];
