<?php

return [
    'navigation' => [
        'title' => 'Embolsadores',
    ],

    'model' => 'Embolsador',

    'form' => [
        'fields' => [
            'name'              => 'Nombre',
            'phone'             => 'Teléfono',
            'pay-basis'         => 'Pago',
            'rate-per-bag'      => 'Tarifa por bolsa',
            'rate-per-bag-help' => 'Se paga por cada bolsa terminada, en la moneda de la empresa.',
        ],
    ],

    'table' => [
        'columns' => [
            'name'         => 'Nombre',
            'phone'        => 'Teléfono',
            'pay-basis'    => 'Pago',
            'rate-per-bag' => 'Tarifa por bolsa',
        ],

        'actions' => [
            'remove' => 'Quitar',
        ],
    ],
];
