<?php

return [
    'navigation' => [
        'settings' => [
            'label' => 'Configuración',
            'group' => 'Ventas',
        ],
    ],

    'documents' => [
        'title'                 => ':document ID n.º :name',
        'date'                  => 'Fecha de :document',
        'expiration-date'       => 'Fecha de vencimiento',
        'product'               => 'Producto',
        'quantity'              => 'Cantidad',
        'unit'                  => 'Unidad',
        'unit-price'            => 'Precio unitario',
        'options'               => 'Opciones',
        'subtotal'              => 'Subtotal',
        'tax'                   => 'Impuesto',
        'discount'              => 'Descuento',
        'grand-total'           => 'Total general',
        'payment-information'   => 'Información de pago',
        'payment-communication' => 'Comunicación de pago',
        'account-details'       => 'en los detalles de esta cuenta:',
    ],

    'return-credit-note' => [
        'title'  => 'Los productos devueltos ya estaban facturados',
        'body'   => 'La factura :invoice incluye productos de esta devolución. ¿Crear una nota de crédito?',
        'action' => 'Abrir la factura para acreditar',
    ],
];
