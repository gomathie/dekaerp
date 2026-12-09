<?php

return [
    'header-actions' => [
        'create' => [
            'label' => 'Nueva Secuencia',

            'notification' => [
                'title' => 'Secuencia creada',
                'body'  => 'La secuencia se ha creado correctamente.',
            ],
        ],

        'restart' => [
            'label'       => 'Numeración de pedidos',
            'heading'     => 'Números de pedidos y transferencias',
            'description' => 'Los pedidos de venta y de compra, las transferencias, los desechos y las órdenes de fabricación llevan el año en su número (SO-260412). Elija qué ocurre cada enero. Los números ya usados nunca cambian.',

            'options' => [
                'restart'              => 'Empezar de nuevo en 0001 cada enero',
                'restart-description'  => 'SO-260412 este año, SO-270001 el año próximo.',
                'continue'             => 'Seguir contando',
                'continue-description' => 'SO-260412 este año, SO-270413 el año próximo.',
            ],

            'notification' => 'Numeración de pedidos guardada.',
            'refused'      => 'No puede cambiar la numeración de esta empresa.',
        ],
    ],
];
