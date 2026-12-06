<?php

return [
    'title' => 'Factura',

    'breadcrumb' => 'Factura',

    'navigation' => [
        'title' => 'Factura',
    ],

    'form' => [
        'invoice-policy' => [
            'label'      => 'Política de facturación',
            'label-help' => 'Definir cómo se generan las facturas a partir de los pedidos de venta.',
            'options'    => [
                'order'    => 'Generar factura según las cantidades pedidas',
                'delivery' => 'Generar factura según las cantidades entregadas',
            ],
        ],
    ],
];
