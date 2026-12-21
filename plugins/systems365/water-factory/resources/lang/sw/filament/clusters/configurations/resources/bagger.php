<?php

return [
    'navigation' => [
        'title' => 'Wafungaji',
    ],

    'model' => 'Mfungaji',

    'form' => [
        'fields' => [
            'name'              => 'Jina',
            'phone'             => 'Simu',
            'pay-basis'         => 'Malipo',
            'rate-per-bag'      => 'Kiwango kwa mfuko',
            'rate-per-bag-help' => 'Hulipwa kwa kila mfuko uliokamilika, kwa sarafu ya kampuni.',
        ],
    ],

    'table' => [
        'columns' => [
            'name'         => 'Jina',
            'phone'        => 'Simu',
            'pay-basis'    => 'Malipo',
            'rate-per-bag' => 'Kiwango kwa mfuko',
        ],

        'actions' => [
            'remove' => 'Ondoa',
        ],
    ],
];
