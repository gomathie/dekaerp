<?php

return [
    'navigation' => [
        'title' => 'Ajustes',
    ],

    'title'      => 'Ajustes da frota',
    'subheading' => 'Ajustes de :company. A frota é ativada e desativada por empresa.',
    'no-company' => 'Escolha primeiro uma empresa: os ajustes da frota são de cada empresa.',

    'sections' => [
        'bookings'                 => 'Reservas',
        'status'                   => 'Status',
        'integrations'             => 'Rastreamento GPS',
        'integrations-description' => 'Conecte sua plataforma de rastreamento GPS para importar seus veículos e a última posição deles.',
    ],

    'status' => [
        'enabled'  => 'A frota está ativada para esta empresa',
        'disabled' => 'A frota está desativada para esta empresa',
    ],

    'fields' => [
        'booking-auto-approve-hours'        => 'Aprovar na hora até (horas)',
        'booking-auto-approve-hours-helper' => 'Deixe vazio para enviar toda reserva a um aprovador. Uma reserva de um veículo específico com esta duração ou menos é aprovada na hora.',
        'booking-max-hours'                 => 'Reserva mais longa (horas)',
        'booking-max-hours-helper'          => 'Deixe vazio para não ter limite.',
        'booking-no-show-minutes'           => 'Não utilizada após (minutos)',
        'booking-no-show-minutes-helper'    => 'Uma reserva não retirada este tempo após o início é liberada.',
        'booking-sms'                       => 'SMS de reservas',
        'booking-sms-helper'                => 'Enviados só pelo provedor de SMS da própria empresa (página da empresa › E-mail e SMS), para o celular do cadastro do funcionário.',
        'telematics-provider'               => 'Plataforma GPS',
        'telematics-provider-helper'        => 'A plataforma de rastreamento GPS usada por esta empresa. Deixe vazio se não usar nenhuma.',
        'telematics-server'                 => 'URL do servidor',
        'telematics-server-helper'          => 'O endereço da sua plataforma GPS.',
        'telematics-node'                   => 'Nó',
        'telematics-node-helper'            => 'Somente PILOT. Deixe 1, a menos que sua conta use outro nó.',
        'telematics-username'               => 'Usuário',
        'telematics-password'               => 'Senha',
    ],

    'actions' => [
        'save' => 'Salvar',

        'enable' => [
            'label'        => 'Ativar a frota',
            'heading'      => 'Ativar a frota para esta empresa?',
            'description'  => 'Veículos e motoristas ficam disponíveis para os usuários desta empresa com permissões de Frota.',
            'notification' => 'Frota ativada',
        ],

        'disable' => [
            'label'        => 'Desativar a frota',
            'heading'      => 'Desativar a frota para esta empresa?',
            'description'  => 'A frota fica oculta e não é possível adicionar veículos nem motoristas. Os dados são mantidos e ativar de novo restaura o acesso.',
            'notification' => 'Frota desativada',
        ],

        'telematics-sync' => [
            'label'        => 'Sincronizar veículos do PILOT',
            'heading'      => 'Importar veículos do PILOT?',
            'description'  => 'Os veículos encontrados no PILOT são criados ou atualizados na frota desta empresa. Os que não estão no PILOT não são alterados.',
            'notification' => ':created criados, :updated atualizados, :skipped ignorados.',
            'error'        => 'A sincronização com o PILOT falhou',
        ],
    ],

    'notifications' => [
        'saved' => 'Ajustes salvos',
    ],
];
