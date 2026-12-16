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
        'telematics-api-version'            => 'Versão da API do PILOT',
        'telematics-api-version-helper'     => 'As contas PILOT usam a v2 até agora. Escolha a v3 só se o PILOT liberou o acesso v3.',
        'telematics-pilot-link'             => 'Link do PILOT',
        'telematics-pilot-link-helper'      => 'O endereço que você abre para entrar no PILOT, por exemplo https://pilot-gps.africa. Só os servidores do PILOT são aceitos.',
        'telematics-account'                => 'Conta',
        'telematics-token'                  => 'Token de acesso',
        'telematics-token-helper'           => 'Crie no Wialon um token só com permissão de consulta e rastreamento online, de preferência para um usuário separado. Nunca entregue um token com acesso total.',
        'telematics-plate-field'            => 'Campo da placa',
        'telematics-plate-field-helper'     => 'O nome do campo de perfil do Wialon que guarda a placa. Deixe vazio para registration_plate.',
        'telematics-allow-http'             => 'Permitir HTTP sem criptografia',
        'telematics-allow-http-helper'      => 'Atenção: sem HTTPS o nome da conta e o código de acesso trafegam sem criptografia. Ative só se a plataforma não responder em HTTPS.',
        'telematics-last-run'               => 'Última sincronização GPS',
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
            'label'        => 'Sincronizar agora',
            'heading'      => 'Trazer veículos e posições da plataforma GPS?',
            'description'  => 'Os veículos da plataforma são criados ou atualizados na frota desta empresa e suas últimas posições são guardadas. Um veículo que veio da plataforma e não está mais lá é desativado, nunca apagado. Veículos cadastrados à mão não são alterados.',
            'notification' => ':created criados, :updated atualizados, :skipped ignorados, :missing não listados (mantidos como estão), :positions posições guardadas.',
            'error'        => 'A sincronização GPS falhou',
        ],
    ],

    'notifications' => [
        'saved'              => 'Ajustes salvos',
        'connection-failed'  => 'Não salvo: a conexão GPS não passou no teste',
        'connection-refused' => 'A plataforma recusou o login. Confira a conta e a senha.',
    ],

    'last-run' => [
        'never'   => 'Ainda não sincronizado',
        'running' => 'Em andamento desde :time',
        'done'    => 'Concluída :time',
        'failed'  => 'Falhou :time: :message',
    ],
];
