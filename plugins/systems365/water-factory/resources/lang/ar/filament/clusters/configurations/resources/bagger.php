<?php

return [
    'navigation' => [
        'title' => 'عمال التعبئة',
    ],

    'model' => 'عامل تعبئة',

    'form' => [
        'fields' => [
            'name'              => 'الاسم',
            'phone'             => 'الهاتف',
            'pay-basis'         => 'الأجر',
            'rate-per-bag'      => 'السعر لكل كيس',
            'rate-per-bag-help' => 'يُدفع عن كل كيس مكتمل، بعملة الشركة.',
        ],
    ],

    'table' => [
        'columns' => [
            'name'         => 'الاسم',
            'phone'        => 'الهاتف',
            'pay-basis'    => 'الأجر',
            'rate-per-bag' => 'السعر لكل كيس',
        ],

        'actions' => [
            'remove' => 'إزالة',
        ],
    ],
];
