<?php

return [
    'navigation' => [
        'title' => 'Configuração',
    ],

    'title' => 'Configuração',

    'sections' => [
        'products'             => 'Produtos iniciais',
        'products-description' => 'Cria o sachê, o filme em kg, o saco de embalagem e o rótulo para esta empresa. Uma segunda execução não adiciona outra cópia.',
    ],

    'products' => [
        'sachet'  => 'Sachês prontos',
        'film'    => 'Filme',
        'packing' => 'Embalagem',
        'label'   => 'Rótulos',
    ],

    'fields' => [
        'sachet-price'    => 'Preço de venda de um saco',
        'film-cost'       => 'Custo de 1 kg de filme',
        'packing-cost'    => 'Custo de um saco de embalagem',
        'label-cost'      => 'Custo de um rótulo',
        'film-kg-per-bag' => 'Filme por saco (kg)',
        'packing-per-bag' => 'Sacos de embalagem por saco',
        'labels-per-bag'  => 'Rótulos por saco',
    ],

    'actions' => [
        'create' => [
            'label'        => 'Criar produtos iniciais',
            'heading'      => 'Criar os produtos iniciais para esta empresa?',
            'description'  => 'Adiciona o sachê, o filme, o saco de embalagem e o rótulo se ainda não existirem. Também cria a receita do saco e preenche os preços informados ainda vazios.',
            'notification' => 'Os produtos iniciais estão prontos',
        ],
    ],
];
