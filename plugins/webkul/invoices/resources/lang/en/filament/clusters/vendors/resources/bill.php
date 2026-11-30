<?php

return [
    'title' => 'Bill',

    'navigation' => [
        'title' => 'Bills',
        'label' => 'Supplier bills (pay later)',
        'hint'  => 'Invoices from suppliers that you pay later. Record the payment when you pay.',
    ],

    'form' => [
        'biller'            => 'Biller',
        'reference'         => 'Reference',
        'payment-reference' => 'Payment Reference',
        'date'              => 'Date',
    ],

    'actions' => [
        'open-product' => [
            'tooltip' => 'Open product',
        ],
    ],
];
