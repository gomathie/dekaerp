<?php

return [
    'model'      => 'Venta en portón',
    'navigation' => [
        'title' => 'Ventas en portón',
    ],
    'columns' => [
        'date'      => 'Fecha',
        'customer'  => 'Cliente',
        'vehicle'   => 'Vehículo',
        'sold'      => 'Bolsas vendidas',
        'loaded'    => 'Bolsas cargadas',
        'invoice'   => 'Factura',
        'on-credit' => 'A crédito',
    ],
    'filters' => [
        'to-load' => 'Pendiente de cargar',
    ],
    'actions' => [
        'load' => [
            'label'        => 'Cargar',
            'quantity'     => 'Bolsas cargadas ahora',
            'notification' => 'Se cargaron :quantity bolsas.',
            'below-stock'  => 'Se cargó más que el stock registrado. El lote más reciente quedó bajo cero; revise los registros del turno.',
        ],
        'sell' => [
            'label'         => 'Venta en portón',
            'customer'      => 'Cliente',
            'customer-help' => 'Déjelo vacío para un conductor ocasional.',
            'driver'        => 'Conductor',
            'driver-help'   => 'Elija o añada el conductor. Al elegirlo se rellena su cliente habitual.',
            'driver-phone'  => 'Teléfono del conductor',
            'product'       => 'Producto',
            'on-credit'     => 'A crédito',
            'paid-into'     => 'Ingresado en',
            'notification'  => 'Venta registrada y facturada.',
        ],
    ],
];
