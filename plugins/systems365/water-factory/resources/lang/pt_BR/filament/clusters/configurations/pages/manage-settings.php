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
];
