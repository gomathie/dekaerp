<?php

return [
    'tabs' => [
        'overview' => 'Visão geral',
        'details'  => 'Detalhes',
        'billing'  => 'Plano e cobrança',
        'modules'  => 'Módulos',
        'people'   => 'Usuários e acessos',
        'money'    => 'Dinheiro',
        'branches' => 'Filiais',
    ],
    'chips' => [
        'active'          => 'Ativa',
        'inactive'        => 'Inativa',
        'commercial'      => 'Comercial',
        'test'            => 'Teste',
        'seats-unlimited' => ':used vagas usadas · sem limite',
        'seats'           => ':used de :limit vagas usadas',
    ],
    'cards' => [
        'users' => [
            'heading'   => 'Usuários e acessos',
            'title'     => ':users usuários, :admins administradores',
            'body'      => ':names administram esta empresa.',
            'body-none' => 'Ainda sem administrador.',
            'cta'       => 'Gerenciar usuários',
        ],
        'setup' => [
            'heading'       => 'Configuração',
            'cta'           => 'Resolver',
            'administrator' => [
                'title' => 'Ainda sem administrador',
                'body'  => 'Ninguém pode entrar para gerenciar esta empresa. Adicione um administrador.',
            ],
            'logo' => [
                'title' => 'Logotipo ausente',
                'body'  => 'Faturas e pedidos são impressos sem logotipo até que um seja adicionado.',
            ],
            'ready' => [
                'title' => 'Pronta',
                'body'  => 'Um administrador pode entrar e os documentos levam o logotipo.',
            ],
        ],
    ],
    'money' => [
        'title'     => 'Moedas',
        'default'   => 'Moeda padrão',
        'permitted' => 'Moedas nos documentos',
    ],
];
