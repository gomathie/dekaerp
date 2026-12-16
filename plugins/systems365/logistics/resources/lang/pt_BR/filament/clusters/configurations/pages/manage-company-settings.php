<?php

return [
    'navigation' => [
        'title' => 'Configurações',
    ],

    'title'      => 'Configurações de Logística',
    'subheading' => 'Configurações para :company. A Logística é ativada e desativada por empresa.',
    'no-company' => 'Primeiro selecione uma empresa: as configurações de Logística são mantidas por empresa.',

    'sections' => [
        'status'                   => 'Status',
        'delivery'                 => 'Comprovante de entrega',
        'operations'               => 'Operações',
        'accounting'               => 'Contabilidade',
        'integrations'             => 'Integrações de telemática',
        'integrations-description' => 'Conecte provedores de rastreamento GPS para importar sua frota.',
    ],

    'status' => [
        'enabled'  => 'A Logística está ativada para esta empresa',
        'disabled' => 'A Logística não está ativada para esta empresa',
    ],

    'readiness' => [
        'label' => 'Prontidão',
        'ok'    => 'Tudo que a Logística precisa está disponível.',
    ],

    'fields' => [
        'require-pod-for-delivery'    => 'Exigir comprovante de entrega para marcar uma remessa como entregue',
        'require-pod-photo'           => 'Exigir uma foto com o comprovante de entrega',
        'stop-link-ttl-hours'         => 'Validade do link da parada (horas)',
        'stop-link-ttl-hours-help'    => 'Por quanto tempo um link de comprovante de entrega permanece utilizável depois de emitido. Um prazo menor é mais seguro: o link é uma credencial e circula em uma URL.',
        'stop-link-rate-limit'        => 'Solicitações do link da parada por minuto',
        'stop-link-rate-limit-help'   => 'Por link e por minuto. Deixe em branco para usar o padrão. Aumente somente se o acesso estiver sendo negado aos seus motoristas.',
        'capture-driver-on-pod'       => 'Registrar o motorista nos comprovantes de entrega',
        'capture-driver-on-pod-help'  => 'Obtém o motorista da viagem da parada para que o comprovante mostre quem estava no local da entrega.',
        'capture-recipient-id'        => 'Solicitar o documento do destinatário',
        'capture-recipient-id-help'   => 'Adiciona um campo de documento obrigatório ao registrar o comprovante. Colete esse dado somente quando houver motivo para isso.',
        'default-service-type'        => 'Tipo de serviço padrão',
        'capacity-check'              => 'Verificação da capacidade do veículo',
        'overdue-grace-minutes'       => 'Em atraso após (minutos além do horário previsto)',
        'free-waiting-minutes'        => 'Tempo de espera gratuito em uma parada (minutos)',
        'free-waiting-minutes-helper' => 'Após esse tempo, é sugerida uma cobrança por espera. Ela nunca é adicionada automaticamente.',
        'invoice-journal'             => 'Diário para faturas de clientes',
        'bill-journal'                => 'Diário para faturas de fornecedores',
        'default-expense-account'     => 'Conta de despesa padrão',
        'expense-approval-required'   => 'As despesas precisam de aprovação antes do faturamento',
        'telematics-provider'         => 'Plataforma de telemetria',
        'telematics-provider-helper'  => 'A plataforma de rastreamento GPS que esta empresa usa. Deixe vazio se não usar nenhuma.',
        'telematics-server'           => 'URL do servidor',
        'telematics-server-helper'    => 'URL base do seu servidor de telemetria.',
        'telematics-node'             => 'Nó',
        'telematics-node-helper'      => 'Apenas PILOT. Deixe em 1 a menos que sua conta use outro nó.',
        'telematics-username'         => 'Usuário',
        'telematics-password'         => 'Senha',
    ],

    'actions' => [
        'save' => 'Salvar',

        'enable' => [
            'label'                     => 'Ativar Logística',
            'heading'                   => 'Ativar Logística para esta empresa?',
            'description'               => 'Os menus e registros de Logística ficam disponíveis para os usuários desta empresa que têm permissões de Logística.',
            'description-with-problems' => 'A Logística pode ser ativada, mas alguns recursos não funcionarão até que estes problemas sejam corrigidos: :problems',
            'notification'              => 'Logística ativada',
        ],

        'disable' => [
            'label'        => 'Desativar Logística',
            'heading'      => 'Desativar Logística para esta empresa?',
            'description'  => 'A Logística fica oculta e nenhum novo registro pode ser criado para esta empresa. Os dados existentes são mantidos e a reativação restaura o acesso.',
            'notification' => 'Logística desativada',
        ],

        'telematics-sync' => [
            'label'        => 'Sincronizar frota PILOT',
            'heading'      => 'Sincronizar frota do PILOT?',
            'description'  => 'Veículos encontrados no PILOT serão criados ou atualizados na frota desta empresa.',
            'notification' => ':created criados, :updated atualizados, :skipped ignorados.',
            'error'        => 'Falha na sincronização com PILOT',
        ],
    ],

    'notifications' => [
        'saved' => 'Configurações salvas',
    ],

    'fleet' => [
        'section'               => 'Uso da frota',
        'description'           => 'O que o despacho faz com um veículo parado, e o tempo de trabalho com que os indicadores da frota são medidos.',
        'off-road-check'        => 'Veículo parado',
        'off-road-check-help'   => 'Um aviso deixa a viagem sair; uma recusa a bloqueia até o veículo voltar ao serviço.',
        'document-check'        => 'Documentos de veículo ou motorista vencidos',
        'document-check-help'   => 'Um aviso deixa a viagem sair; recusar a impede até o documento ser renovado. Documentos a vencer sempre avisam.',
        'working-days-per-week' => 'Dias úteis por semana',
        'working-hours-per-day' => 'Horas de trabalho por dia',
    ],

    'notifications-section' => [
        'section'     => 'Avisos aos clientes',
        'description' => 'Avise os clientes por e-mail ou SMS quando uma remessa estiver a caminho, saiu para entrega, foi entregue ou não pôde ser entregue. Cada mensagem traz um link de rastreamento.',
        'email'       => 'Enviar e-mail aos clientes',
        'sms'         => 'Enviar SMS aos clientes',
        'sms-help'    => 'Enviado apenas pelo provedor de SMS próprio desta empresa, configurado pelo suporte DEKA em E-mail e SMS da empresa. Sem provedor, nenhum SMS é enviado.',
    ],
];
