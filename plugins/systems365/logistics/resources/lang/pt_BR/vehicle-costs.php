<?php

return [
    'document-check' => [
        'warn'  => 'Avisar e deixar a viagem sair',
        'block' => 'Recusar o despacho',
    ],

    'expense' => [
        'fuel'     => 'Combustível: :litres L em :station',
        'service'  => 'Serviço: :description',
        'contract' => ':type :number, período a partir de :period',
    ],

    'errors' => [
        'no-category' => 'Não há categoria de despesa ativa com o código :code, então este custo não pode ser lançado. Adicione uma em Logística > Configuração > Categorias de despesa.',
    ],

    'trip' => [
        'section'        => 'Combustível e emissões',
        'litres'         => 'Combustível comprado nesta viagem (L)',
        'co2'            => 'CO2 desse combustível',
        'odometer-lower' => 'A leitura inicial de :reading km é menor que os :last km do veículo em :date. Confira as leituras do hodômetro.',
    ],

    'report' => [
        'title'        => 'Custos de veículos',
        'subheading'   => 'Custos aprovados e faturados por veículo no período escolhido, ou nos últimos 30 dias, frente à receita das remessas transportadas. Os valores são somados como registrados, sem conversão de moeda.',
        'not-measured' => 'Não medido',
        'columns'      => [
            'vehicle'        => 'Veículo',
            'fuel'           => 'Combustível',
            'services'       => 'Serviços',
            'contracts'      => 'Contratos',
            'subcontracting' => 'Subcontratação',
            'other'          => 'Outros',
            'total'          => 'Custo total',
            'revenue'        => 'Receita',
            'km'             => 'Km',
            'cost_per_km'    => 'Custo por km',
            'co2'            => 'CO2',
            'consumption'    => 'Combustível (L/100 km)',
        ],
        'filters' => [
            'vehicle-type' => 'Tipo de veículo',
        ],
    ],
];
