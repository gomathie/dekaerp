<?php

return [
    'navigation' => [
        'title' => 'Configurações',
    ],

    'title'      => 'Configurações da fábrica de água',
    'subheading' => 'Configurações de :company. O espaço é ligado e desligado por empresa.',
    'no-company' => 'Selecione uma empresa primeiro: as configurações da fábrica de água ficam por empresa.',

    'sections' => [
        'status' => 'Status',
    ],

    'fields' => [
        'lot-prefix'  => 'Prefixo do lote',
        'shift-names' => 'Nomes dos turnos',
        'checklist'   => 'Verificações de qualidade',
    ],

    'status' => [
        'enabled'  => 'O espaço da fábrica de água está ligado para esta empresa',
        'disabled' => 'O espaço da fábrica de água está desligado para esta empresa',
    ],

    'actions' => [
        'defaults' => [
            'label'        => 'Salvar padrões da fábrica',
            'notification' => 'Padrões da fábrica salvos',
        ],

        'enable' => [
            'label'        => 'Ligar fábrica de água',
            'heading'      => 'Ligar o espaço da fábrica de água para esta empresa?',
            'description'  => 'A configuração e as telas da fábrica ficam disponíveis para os usuários desta empresa que tiverem as permissões correspondentes.',
            'notification' => 'Fábrica de água ligada',
        ],

        'disable' => [
            'label'        => 'Desligar fábrica de água',
            'heading'      => 'Desligar o espaço da fábrica de água para esta empresa?',
            'description'  => 'O espaço fica oculto. Os produtos e o estoque existentes são mantidos, e ligar de novo restaura o acesso.',
            'notification' => 'Fábrica de água desligada',
        ],
    ],

    'flow' => [
        'section'     => 'Como esta fábrica funciona',
        'description' => 'Escolha uma configuração e depois altere qualquer parte. Desativar uma parte apenas a oculta; nada é excluído.',
        'preset'      => 'Configuração',
        'presets'     => [
            'standard' => 'Padrão: entregas com controle de qualidade',
            'gate'     => 'Vendas no portão (estilo Blue Water)',
            'custom'   => 'Combinação própria',
        ],
        'preset-descriptions' => [
            'standard' => 'Nossos caminhões entregam os pedidos e cada lote aguarda a liberação de qualidade.',
            'gate'     => 'Os motoristas compram e carregam no portão. Materiais, ensacadores, o dinheiro da segurança e o fechamento do dia são contados. Os caminhões próprios continuam ativos.',
        ],
        'parts' => [
            'gate_sales'           => 'Vendas e carregamento no portão',
            'truck_deliveries'     => 'Entregas com nossos caminhões',
            'bagger_register'      => 'Registro de ensacadores',
            'material_check'       => 'Entrega de materiais e conferência de sacos',
            'security_collections' => 'Recebimentos da segurança',
            'day_close'            => 'Fechamento do dia com contagem no chão',
        ],
        'on'      => 'Ativo',
        'off'     => 'Inativo',
        'actions' => [
            'preset' => [
                'label'        => 'Escolher uma configuração',
                'heading'      => 'Escolha como esta fábrica funciona',
                'description'  => 'As partes são preenchidas a partir da configuração. Padrão também ativa a retenção de qualidade do produto em saquinhos; Vendas no portão a desativa.',
                'notification' => 'Configuração salva',
            ],
            'parts' => [
                'label'        => 'Alterar partes',
                'notification' => 'Partes salvas',
            ],
        ],
    ],

    'business-type' => 'Água em saquinho',
];
