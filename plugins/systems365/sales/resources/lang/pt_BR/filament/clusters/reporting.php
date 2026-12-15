<?php

return [
    'navigation'      => 'Relatórios',
    'export-complete' => 'Sua exportação de vendas está pronta: :count linhas.',

    'analysis' => [
        'title'      => 'Análise de vendas',
        'subheading' => 'Pedidos confirmados e faturas sem pedido, na moeda da empresa. Agrupe por cliente, vendedor ou mês para ver os totais.',
        'export'     => 'Exportar para Excel',
        'sum'        => 'Total',
        'columns'    => [
            'reference'   => 'Pedido',
            'date'        => 'Data',
            'customer'    => 'Cliente',
            'salesperson' => 'Vendedor',
            'untaxed'     => 'Sem impostos',
            'total'       => 'Total',
        ],
        'groups' => [
            'customer'    => 'Cliente',
            'salesperson' => 'Vendedor',
            'month'       => 'Mês',
        ],
        'filters' => [
            'from'  => 'De',
            'until' => 'Até',
        ],
    ],

    'by-product' => [
        'title'      => 'Vendas por produto',
        'subheading' => 'Linhas de pedidos confirmados e de faturas sem pedido, na moeda da empresa. Agrupe por produto ou categoria para ver quantidades e totais.',
        'export'     => 'Exportar para Excel',
        'sum'        => 'Total',
        'average'    => 'Média',
        'columns'    => [
            'product'        => 'Produto',
            'category'       => 'Categoria',
            'order'          => 'Pedido ou fatura',
            'date'           => 'Data',
            'customer'       => 'Cliente',
            'sku'            => 'Referência',
            'country'        => 'País',
            'unit-price'     => 'Preço unitário',
            'quantity'       => 'Quantidade',
            'untaxed'        => 'Sem impostos',
            'cost'           => 'Custo',
            'gross-margin'   => 'Margem bruta',
            'margin-percent' => 'Margem %',
            'none'           => 'Sem produto',
        ],
        'groups' => [
            'month'    => 'Mês',
            'product'  => 'Produto',
            'category' => 'Categoria',
        ],
        'stock' => [
            'heading'     => 'Estoque e próximo mês',
            'description' => 'Para cada produto vendido nesta visão: quanto foi vendido, quanto há em estoque, a previsão sugerida para o próximo mês (média mensal dos últimos três meses completos, arredondada para cima) e a sua própria previsão, se informada.',
            'product'     => 'Produto',
            'sold'        => 'Vendido',
            'on-hand'     => 'Em estoque',
            'suggested'   => 'Sugerida (próximo mês)',
            'forecast'    => 'Sua previsão (próximo mês)',
        ],
        'forecast' => [
            'action'     => 'Informar previsão',
            'product'    => 'Produto',
            'month'      => 'Mês',
            'quantity'   => 'Quantidade prevista',
            'saved'      => 'Previsão salva',
            'invalid'    => 'Escolha este mês ou um dos seis seguintes, e uma quantidade de zero ou mais.',
            'suggestion' => 'Sugerida: :quantity (média dos últimos três meses completos, arredondada para cima). Mantenha ou digite a sua.',
            'all'        => [
                'action'      => 'Prever todos os produtos',
                'description' => 'Cada produto vendido nos últimos três meses completos recebe a previsão sugerida para o mês escolhido. As previsões já definidas para esse mês são mantidas.',
                'done'        => 'Previsão definida para :count produtos',
                'kept'        => 'Mantidas :count previsões já definidas para esse mês.',
            ],
        ],
        'filters' => [
            'from'  => 'De',
            'until' => 'Até',
        ],
    ],
];
