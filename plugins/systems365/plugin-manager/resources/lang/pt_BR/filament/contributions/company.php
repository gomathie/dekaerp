<?php

return [
    'modules' => [
        'title'       => 'Plugins',
        'description' => 'Which installed plugins this company is entitled to. The same grants are managed from the Companies action on the Plugins page; enforcement is applied per plugin as it is rolled out.',
    ],

    'list' => [
        'modules' => 'Módulos',
        'count'   => ':count de :total',
    ],

    'page' => [
        'heading'            => 'Módulos',
        'description'        => 'Ative ou desative um módulo só para esta empresa. Um módulo de que outro precisa continua ativo.',
        'change'             => 'Alterar módulos',
        'change-description' => 'Marque os módulos que esta empresa pode usar.',
        'saved'              => 'Módulos salvos',
        'switch-on'          => 'Agora disponível: :modules. Cada um continua desligado até ser ativado na sua própria página de Configurações, trabalhando nesta empresa.',
        'on'                 => 'Ativados',
        'off'                => 'Desativados',
        'none'               => 'Nenhum',
        'card-title'         => ':count de :total ativados',
        'card-cta'           => 'Alterar módulos',
    ],
];
