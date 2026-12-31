<?php

return [
    'navigation' => [
        'settings' => [
            'label' => 'Settings',
            'group' => 'Sales',
        ],
    ],

    'documents' => [
        'title'                 => ':document ID #:name',
        'date'                  => ':document Date',
        'expiration-date'       => 'Expiration Date',
        'product'               => 'Product',
        'quantity'              => 'Quantity',
        'unit'                  => 'Unit',
        'unit-price'            => 'Unit Price',
        'options'               => 'Options',
        'subtotal'              => 'Subtotal',
        'tax'                   => 'Tax',
        'discount'              => 'Discount',
        'grand-total'           => 'Grand Total',
        'payment-information'   => 'Payment Information',
        'payment-communication' => 'Payment Communication',
        'account-details'       => 'on this account details:',
    ],

    'return-credit-note' => [
        'title'  => 'Returned goods were already invoiced',
        'body'   => 'Invoice :invoice includes goods from this return. Make a credit note?',
        'action' => 'Open invoice to credit',
    ],
];
