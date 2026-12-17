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

    'actions' => [
        'create' => [
            'label'        => 'Criar produtos iniciais',
            'heading'      => 'Criar os produtos iniciais para esta empresa?',
            'description'  => 'Adiciona o sachê, o filme, o saco de embalagem e o rótulo se ainda não existirem.',
            'notification' => 'Os produtos iniciais estão prontos',
        ],
    ],
];
