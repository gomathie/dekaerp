<?php

return [
    'navigation' => [
        'title' => 'Cierre',
    ],
    'title' => 'Cerrar un viaje',
    'fields' => [
        'trip'      => 'Viaje',
        'invoice'   => 'Factura',
        'method'    => 'Método',
        'amount'    => 'Importe',
        'reference' => 'Referencia de Mobile Money',
        'counted'   => 'Efectivo contado',
        'key'       => 'Clave de envío',
    ],
    'methods' => [
        'cash'   => 'Efectivo',
        'momo'   => 'Mobile Money',
        'credit' => 'Crédito',
    ],
    'actions' => [
        'close' => 'Cerrar viaje',
    ],
    'notifications' => [
        'closed' => 'El viaje ha sido cerrado.',
    ],
];
