<?php

return [
    'title' => 'Factura de proveedor',

    'navigation' => [
        'title' => 'Facturas de proveedor',
        'label' => 'Facturas por pagar',
        'hint'  => 'Facturas que pagará más tarde, y mercancía para el stock. Electricidad, alquiler o una factura de proveedor aún sin pagar van aquí.',
    ],

    'form' => [
        'biller'            => 'Emisor',
        'reference'         => 'Referencia',
        'payment-reference' => 'Referencia de pago',
        'date'              => 'Fecha',
    ],

    'actions' => [
        'open-product' => [
            'tooltip' => 'Abrir producto',
        ],
    ],
];
