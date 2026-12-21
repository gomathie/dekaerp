<?php

return [
    'navigation' => [
        'title' => 'Baggers',
    ],

    'model' => 'Bagger',

    'form' => [
        'fields' => [
            'name'              => 'Name',
            'phone'             => 'Phone',
            'pay-basis'         => 'Pay',
            'rate-per-bag'      => 'Rate per bag',
            'rate-per-bag-help' => 'Paid for each finished bag, in the company currency.',
        ],
    ],

    'table' => [
        'columns' => [
            'name'         => 'Name',
            'phone'        => 'Phone',
            'pay-basis'    => 'Pay',
            'rate-per-bag' => 'Rate per bag',
        ],

        'actions' => [
            'remove' => 'Remove',
        ],
    ],
];
