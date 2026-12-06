<?php

return [
    'title' => 'Bill',

    'navigation' => [
        'title' => 'Bills',
        'label' => 'Bills to pay',
        'hint'  => 'Invoices you will pay later, and goods for stock. Electricity, rent or a supplier invoice you have not paid yet go here.',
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
