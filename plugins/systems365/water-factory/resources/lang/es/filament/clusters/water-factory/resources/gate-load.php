<?php

return [
    'model'      => 'Carga en portón',
    'navigation' => [
        'title' => 'Cargas en portón',
    ],
    'columns' => [
        'loaded-at'   => 'Cargado',
        'customer'    => 'Cliente',
        'driver'      => 'Conductor',
        'vehicle'     => 'Vehículo',
        'quantity'    => 'Bolsas cargadas',
        'invoice'     => 'Factura',
        'payment'     => 'Pago',
        'below-stock' => 'Bajo el stock',
    ],
    'filters' => [
        'waiting' => 'Esperando factura',
    ],
    'invoice-states' => [
        'waiting' => 'Esperando factura',
        'linked'  => 'Facturado',
    ],
    'payment-states' => [
        'unpaid'        => 'Sin pagar',
        'paid'          => 'Pagado',
        'on_credit'     => 'A crédito',
        'with_security' => 'Con seguridad',
    ],
    'actions' => [
        'load-without-invoice' => [
            'label' => 'Cargar sin factura',
            'notes' => 'Notas',
        ],
        'invoice' => [
            'label'        => 'Hacer factura',
            'notification' => 'Factura hecha.',
        ],
    ],
    'reminder' => [
        'title' => 'Una carga espera su factura',
        'body'  => ':quantity bolsas cargadas para :driver (:vehicle) sin factura. Abra Cargas en portón para hacerla.',
    ],
];
