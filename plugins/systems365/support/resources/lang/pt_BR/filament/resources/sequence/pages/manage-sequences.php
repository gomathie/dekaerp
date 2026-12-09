<?php

return [
    'header-actions' => [
        'create' => [
            'label' => 'Nova Sequência',

            'notification' => [
                'title' => 'Sequência criada',
                'body'  => 'A sequência foi criada com sucesso.',
            ],
        ],

        'restart' => [
            'label'       => 'Numeração de pedidos',
            'heading'     => 'Números de pedidos e transferências',
            'description' => 'Pedidos de venda e de compra, transferências, sucatas e ordens de produção trazem o ano no número (SO-260412). Escolha o que acontece a cada janeiro. Números já usados nunca mudam.',

            'options' => [
                'restart'              => 'Recomeçar em 0001 a cada janeiro',
                'restart-description'  => 'SO-260412 este ano, SO-270001 no próximo ano.',
                'continue'             => 'Continuar contando',
                'continue-description' => 'SO-260412 este ano, SO-270413 no próximo ano.',
            ],

            'notification' => 'Numeração de pedidos salva.',
            'refused'      => 'Você não pode alterar a numeração desta empresa.',
        ],
    ],
];
