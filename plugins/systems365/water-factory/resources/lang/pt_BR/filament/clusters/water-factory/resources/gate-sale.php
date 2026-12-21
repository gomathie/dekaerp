<?php

return [
    'model'      => 'Venda no portão',
    'navigation' => [
        'title' => 'Vendas no portão',
    ],
    'columns' => [
        'date'      => 'Data',
        'customer'  => 'Cliente',
        'vehicle'   => 'Veículo',
        'sold'      => 'Sacos vendidos',
        'loaded'    => 'Sacos carregados',
        'invoice'   => 'Fatura',
        'on-credit' => 'A crédito',
    ],
    'filters' => [
        'to-load' => 'Ainda a carregar',
    ],
    'actions' => [
        'load' => [
            'label'        => 'Carregar',
            'quantity'     => 'Sacos carregados agora',
            'notification' => ':quantity sacos carregados.',
            'below-stock'  => 'Foi carregado mais do que o estoque registrado. O lote mais recente ficou abaixo de zero; confira os registros do turno.',
        ],
        'sell' => [
            'label'         => 'Venda no portão',
            'customer'      => 'Cliente',
            'customer-help' => 'Deixe vazio para um motorista avulso.',
            'driver'        => 'Motorista',
            'driver-help'   => 'Escolha ou adicione o motorista. Escolhê-lo preenche o cliente habitual.',
            'driver-phone'  => 'Telefone do motorista',
            'product'       => 'Produto',
            'on-credit'     => 'A crédito',
            'paid-into'     => 'Recebido em',
            'notification'  => 'Venda registrada e faturada.',
        ],
    ],
];
