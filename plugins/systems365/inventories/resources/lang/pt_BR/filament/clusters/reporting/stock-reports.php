<?php

return [
    'common' => [
        'product'         => 'Produto',
        'category'        => 'Categoria',
        'warehouse'       => 'Armazém',
        'on-hand'         => 'Em estoque',
        'value'           => 'Valor ao custo',
        'unit-cost'       => 'Custo unitário',
        'total'           => 'Total',
        'export'          => 'Exportar',
        'export-complete' => 'Sua exportação de :count linhas está pronta.',
    ],

    'by-warehouse' => [
        'title'      => 'Estoque por armazém',
        'subheading' => 'O que cada armazém tem agora, o que está reservado para pedidos e o que está livre.',

        'columns' => [
            'reserved'  => 'Reservado',
            'available' => 'Disponível',
        ],
    ],

    'ageing' => [
        'title'      => 'Idade do estoque',
        'subheading' => 'Há quanto tempo o estoque está aqui, desde a chegada.',

        'columns' => [
            'age-0-30'    => '0–30 dias',
            'age-31-60'   => '31–60 dias',
            'age-61-90'   => '61–90 dias',
            'age-over-90' => 'Mais de 90 dias',
            'oldest'      => 'Mais antigo desde',
        ],
    ],

    'slow-movers' => [
        'title'        => 'Produtos parados',
        'subheading'   => 'Produtos em estoque que não saíram para um cliente ou produção no período escolhido.',
        'never'        => 'Nunca',
        'period'       => 'Sem saída há :days dias',
        'period-field' => 'Período',

        'columns' => [
            'last-out' => 'Última saída',
        ],
    ],

    'forecast' => [
        'title'      => 'Previsão de estoque',
        'subheading' => 'Em estoque, mais recebimentos a chegar, menos entregas a sair.',
        'short-only' => 'Só faltas',

        'columns' => [
            'incoming' => 'Entradas',
            'outgoing' => 'Saídas',
            'forecast' => 'Previsão',
        ],
    ],

    'value' => [
        'title'      => 'Valor do estoque',
        'subheading' => 'Valor no início do período, o que entrou, o que saiu ao custo e o valor no fim, conforme os livros.',
        'periodic'   => 'Esta empresa valoriza o estoque pelo preço de custo, não a cada movimento, então não há valores registrados para mostrar. Peça ao suporte DEKA para ativar em Inventário › Configurações › Valorização do estoque.',
        'period'     => 'Período: :from a :until',
        'from'       => 'De',
        'until'      => 'Até',

        'columns' => [
            'opening-quantity' => 'Qtd. inicial',
            'opening-value'    => 'Valor inicial',
            'in-quantity'      => 'Qtd. entrada',
            'in-value'         => 'Valor entrada',
            'out-quantity'     => 'Qtd. saída',
            'out-value'        => 'Valor saída (custo das vendas)',
            'closing-quantity' => 'Qtd. final',
            'closing-value'    => 'Valor final',
        ],
    ],
];
