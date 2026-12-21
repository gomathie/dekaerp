<?php

return [
    'model'      => 'Gate sale',
    'navigation' => [
        'title' => 'Gate sales',
    ],
    'columns' => [
        'date'      => 'Date',
        'customer'  => 'Customer',
        'vehicle'   => 'Vehicle',
        'sold'      => 'Bags sold',
        'loaded'    => 'Bags loaded',
        'invoice'   => 'Invoice',
        'on-credit' => 'On credit',
    ],
    'filters' => [
        'to-load' => 'Still to load',
    ],
    'actions' => [
        'load' => [
            'label'        => 'Load',
            'quantity'     => 'Bags loaded now',
            'notification' => 'Loaded :quantity bags.',
            'below-stock'  => 'More was loaded than the recorded stock. The newest batch went below zero; check the shift records.',
        ],
        'sell' => [
            'label'         => 'Gate sale',
            'customer'      => 'Customer',
            'customer-help' => 'Leave empty for a walk-in driver.',
            'driver'        => 'Driver',
            'driver-help'   => 'Choose or add the driver. Picking him fills in his usual customer.',
            'driver-phone'  => 'Driver phone',
            'product'       => 'Product',
            'on-credit'     => 'On credit',
            'paid-into'     => 'Paid into',
            'notification'  => 'Sale recorded and invoiced.',
        ],
    ],
];
