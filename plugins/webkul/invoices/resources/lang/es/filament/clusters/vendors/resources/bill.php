<?php

return [
    'title' => 'Factura de proveedor',

    'navigation' => [
        'title' => 'Facturas de proveedor',
        'label' => 'Facturas de proveedor (pagar después)',
        'hint'  => 'Facturas de proveedores que paga más tarde. Registre el pago cuando pague.',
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
