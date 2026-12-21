<?php

return [
    'navigation' => [
        'title' => 'Фасовщики',
    ],

    'model' => 'Фасовщик',

    'form' => [
        'fields' => [
            'name'              => 'Имя',
            'phone'             => 'Телефон',
            'pay-basis'         => 'Оплата',
            'rate-per-bag'      => 'Ставка за мешок',
            'rate-per-bag-help' => 'Платится за каждый готовый мешок, в валюте компании.',
        ],
    ],

    'table' => [
        'columns' => [
            'name'         => 'Имя',
            'phone'        => 'Телефон',
            'pay-basis'    => 'Оплата',
            'rate-per-bag' => 'Ставка за мешок',
        ],

        'actions' => [
            'remove' => 'Убрать',
        ],
    ],
];
