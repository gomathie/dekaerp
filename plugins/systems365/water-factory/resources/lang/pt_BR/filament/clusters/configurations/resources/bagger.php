<?php

return [
    'navigation' => [
        'title' => 'Ensacadores',
    ],

    'model' => 'Ensacador',

    'form' => [
        'fields' => [
            'name'              => 'Nome',
            'phone'             => 'Telefone',
            'pay-basis'         => 'Pagamento',
            'rate-per-bag'      => 'Valor por saco',
            'rate-per-bag-help' => 'Pago por cada saco pronto, na moeda da empresa.',
        ],
    ],

    'table' => [
        'columns' => [
            'name'         => 'Nome',
            'phone'        => 'Telefone',
            'pay-basis'    => 'Pagamento',
            'rate-per-bag' => 'Valor por saco',
        ],

        'actions' => [
            'remove' => 'Remover',
        ],
    ],
];
