<?php

return [
    'navigation' => [
        'title' => 'Categorias',
        'group' => 'Produtos',
    ],

    'form' => [
        'sections' => [
            'inventory' => [
                'title' => 'Estoque',

                'fieldsets' => [
                    'logistics' => [
                        'title' => 'Logística',

                        'fields' => [
                            'routes' => 'Rotas',
                        ],
                    ],
                ],
            ],
        ],
    ],

    'infolist' => [
        'sections' => [
            'inventory' => [
                'title' => 'Estoque',

                'subsections' => [
                    'logistics' => [
                        'title' => 'Logística',

                        'entries' => [
                            'routes'     => 'Rotas do armazém',
                            'route_name' => 'Nome da rota',
                        ],
                    ],
                ],
            ],
        ],
    ],

    'costing' => [
        'title'       => 'Custeio',
        'cost-method' => 'Método de custo',
        'inherited'   => 'Igual à categoria pai (custo médio se nenhuma)',
        'help'        => 'Usado quando a empresa valoriza o estoque a cada movimentação. A mudança vale a partir da próxima movimentação: o estoque disponível vira o primeiro lote ao custo médio atual.',

        'methods' => [
            'average' => 'Custo médio',
            'fifo'    => 'Primeiro a entrar, primeiro a sair (FIFO)',
        ],
    ],
];
