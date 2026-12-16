<?php

return [
    'navigation' => [
        'documents' => 'Documentos',
        'fuel'      => 'Registro de combustível',
        'services'  => 'Registro de serviços',
    ],

    'models' => [
        'document'      => 'Documento',
        'fuel-entry'    => 'Abastecimento',
        'service-entry' => 'Serviço',
    ],

    'fields' => [
        'subject'           => 'Para',
        'subject-vehicle'   => 'Veículo',
        'subject-driver'    => 'Motorista',
        'vehicle'           => 'Veículo',
        'driver'            => 'Motorista',
        'type'              => 'Tipo',
        'number'            => 'Número',
        'issued-at'         => 'Emitido ou início',
        'expires-at'        => 'Vence ou fim',
        'expires-at-helper' => 'Deixe vazio se não vencer.',
        'file'              => 'Digitalização ou foto',
        'open-file'         => 'Abrir',
        'notes'             => 'Observações',
        'contract'          => 'Custo do contrato',
        'contract-helper'   => 'Para leasing, aluguel ou seguro pago todo mês ou todo ano. Se a empresa usa Logística, cada período é lançado como despesa do veículo.',
        'recurring-amount'  => 'Valor por período',
        'period'            => 'A cada',
        'company'           => 'Empresa',
        'filled-at'         => 'Data do abastecimento',
        'fuel-type'         => 'Combustível',
        'litres'            => 'Litros',
        'amount'            => 'Valor pago',
        'odometer'          => 'Hodômetro (km)',
        'odometer-helper'   => 'A leitura do painel. Não pode ser menor que a última leitura.',
        'station'           => 'Posto',
        'receipt'           => 'Recibo',
        'co2'               => 'CO2 (kg)',
        'consumption'       => 'L/100 km',
        'consumption-help'  => 'Litros abastecidos desde o último abastecimento com leitura do hodômetro, a cada 100 km. Exato quando os dois abastecimentos foram de tanque cheio.',
        'expense'           => 'Lançado como despesa',
        'serviced-at'       => 'Data',
        'description'       => 'Serviço realizado',
        'vendor'            => 'Oficina',
        'started-at'        => 'De',
        'ended-at'          => 'Até',
        'planned'           => 'Planejado',
        'trip'              => 'Viagem',
    ],

    'status' => [
        'expired'   => 'Vencido',
        'expiring'  => 'Vence em breve',
        'valid'     => 'Válido',
        'no-expiry' => 'Não vence',
    ],

    'filters' => [
        'attention' => 'Precisa de atenção',
    ],

    'widget' => [
        'expired'              => 'Documentos vencidos',
        'expired-description'  => 'Ainda não substituídos por um mais recente',
        'expiring'             => 'Vencem em breve',
        'expiring-description' => 'Dentro do prazo de alerta das configurações da Frota',
        'missing'              => 'Nenhum documento',
        'missing-description'  => 'Veículos e motoristas ativos sem nenhum documento',
    ],

    'overview' => [
        'expired'  => '{1} :count documento de veículo ou motorista vencido|[2,*] :count documentos de veículo ou motorista vencidos',
        'expiring' => '{1} :count documento de veículo ou motorista vence em breve|[2,*] :count documentos de veículo ou motorista vencem em breve',
    ],

    'checker' => [
        'expired'  => ':subject: :type venceu em :date.',
        'expiring' => ':subject: :type vence em :date.',
        'vehicle'  => 'Veículo :name',
        'driver'   => 'Motorista :name',
    ],

    'assignments' => [
        'title'       => 'Motoristas',
        'current'     => 'Motorista atual',
        'nobody'      => 'Ninguém designado',
        'assign'      => 'Designar motorista',
        'plan'        => 'Planejar um motorista',
        'from'        => 'Assume a partir de',
        'start'       => 'Começar agora',
        'end'         => 'Encerrar',
        'planned'     => 'Planejado',
        'on-the-road' => 'Ainda dirigindo',
        'saved'       => 'Histórico de motoristas salvo',
    ],

    'odometer' => [
        'title'   => 'Hodômetro e motorista',
        'empty'   => 'Ainda não há leituras do hodômetro.',
        'at'      => 'Quando',
        'source'  => 'Origem',
        'sources' => [
            'fuel'    => 'Abastecimento',
            'service' => 'Serviço',
            'booking' => 'Reserva',
            'trip'    => 'Viagem',
        ],
    ],

    'settings' => [
        'section'           => 'Documentos',
        'alert-days'        => 'Avisar antes do vencimento (dias)',
        'alert-days-helper' => 'Um documento que vence dentro desse número de dias aparece como vencendo em breve.',
    ],

    'errors' => [
        'document-one-subject'          => 'Escolha um veículo ou um motorista para este documento.',
        'document-type-mismatch'        => 'Este tipo de documento não pertence a esse veículo ou motorista.',
        'document-expires-before-issue' => 'A data de vencimento não pode ser anterior à de emissão.',
        'contract-not-allowed'          => 'Você não pode definir nem alterar valores de contrato.',
        'contract-amount'               => 'O valor por período deve ser maior que zero.',
        'contract-period'               => 'Escolha com que frequência o contrato é pago.',
        'file-type'                     => 'Envie um arquivo PDF, JPEG, PNG ou WebP de no máximo 10 MB.',
        'assignment-open'               => ':driver ainda está dirigindo este veículo. Encerre isso primeiro.',
        'assignment-ends-before-start'  => 'O fim não pode ser anterior ao início.',
        'assignment-future'             => 'Esse horário está no futuro. Use Planejar um motorista para um motorista futuro.',
        'other-company'                 => 'Esse registro pertence a uma empresa em que você não trabalha.',
        'vehicle-required'              => 'Escolha um veículo primeiro.',
        'fuel-type'                     => 'Escolha o combustível.',
        'service-description'           => 'Descreva o serviço realizado.',
        'date-in-future'                => 'A data não pode estar no futuro.',
        'number'                        => 'Informe um número de pelo menos :min.',
        'odometer-invalid'              => 'Informe uma leitura válida do hodômetro em km.',
        'odometer-lower'                => 'A leitura de :reading km é menor que a última, :last km em :date (:source). Confira o número.',
        'cost-has-expense'              => 'Este lançamento está registrado como despesa da Logística, então não pode ser excluído aqui.',
    ],

    'enums' => [
        'document-type' => [
            'insurance'      => 'Seguro',
            'roadworthiness' => 'Inspeção veicular',
            'permit'         => 'Licença',
            'contract'       => 'Contrato de leasing ou aluguel',
            'other'          => 'Outro',
            'licence'        => 'Carteira de motorista',
            'medical'        => 'Atestado médico',
        ],
        'contract-period' => [
            'monthly' => 'Mês',
            'yearly'  => 'Ano',
        ],
        'fuel-type' => [
            'diesel' => 'Diesel',
            'petrol' => 'Gasolina',
            'lpg'    => 'GLP',
        ],
    ],
];
