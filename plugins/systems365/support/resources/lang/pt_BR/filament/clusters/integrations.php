<?php

return [
    'group'      => 'Geral',
    'title'      => 'Integrações',
    'subheading' => 'Conexões com serviços externos usadas por todas as empresas. Somente um superadministrador vê esta página.',
    'none'       => 'Ainda não há integrações disponíveis.',

    'errors' => [
        'not-allowed' => 'Somente um superadministrador ativo pode alterar as integrações.',
    ],

    'companies' => [
        'title'        => 'Conexões das empresas',
        'description'  => 'Cada serviço externo conectado pelas empresas clientes e as empresas que o usam. Somente leitura.',
        'empty'        => 'Nenhuma empresa conectou um serviço externo ainda.',
        'count'        => '{1} :count empresa|[2,*] :count empresas',
        'changed-in'   => 'Alterado em :place',
        'company-page' => 'Página da empresa › E-mail e SMS',
        'columns'      => [
            'company'  => 'Empresa',
            'provider' => 'Provedor',
            'status'   => 'Situação',
            'checked'  => 'Última verificação',
        ],
        'statuses' => [
            'working' => 'Funcionando',
            'failing' => 'Com falha',
            'waiting' => 'Aguardando',
            'off'     => 'Desligado',
        ],
        'services' => [
            'email' => 'Servidor de e-mail',
            'sms'   => 'SMS',
        ],
    ],
];
