<?php

return [
    'model'      => 'Gate load',
    'navigation' => [
        'title' => 'Gate loads',
    ],
    'columns' => [
        'loaded-at'   => 'Loaded',
        'customer'    => 'Customer',
        'driver'      => 'Driver',
        'vehicle'     => 'Vehicle',
        'quantity'    => 'Bags loaded',
        'invoice'     => 'Invoice',
        'payment'     => 'Payment',
        'below-stock' => 'Below stock',
    ],
    'filters' => [
        'waiting' => 'Waiting for invoice',
    ],
    'invoice-states' => [
        'waiting' => 'Waiting for invoice',
        'linked'  => 'Invoiced',
    ],
    'payment-states' => [
        'unpaid'        => 'Unpaid',
        'paid'          => 'Paid',
        'on_credit'     => 'On credit',
        'with_security' => 'With security',
    ],
    'actions' => [
        'load-without-invoice' => [
            'label' => 'Load without invoice',
            'notes' => 'Notes',
        ],
        'invoice' => [
            'label'        => 'Make invoice',
            'notification' => 'Invoice made.',
        ],
    ],
    'reminder' => [
        'title' => 'A load is waiting for its invoice',
        'body'  => ':quantity bags loaded for :driver (:vehicle) without an invoice. Open Gate loads to make it.',
    ],
];
