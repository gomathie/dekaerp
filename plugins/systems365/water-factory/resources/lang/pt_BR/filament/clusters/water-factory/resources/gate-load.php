<?php

return [
    'model'      => 'Carga no portão',
    'navigation' => [
        'title' => 'Cargas no portão',
    ],
    'columns' => [
        'loaded-at'   => 'Carregado',
        'customer'    => 'Cliente',
        'driver'      => 'Motorista',
        'vehicle'     => 'Veículo',
        'quantity'    => 'Sacos carregados',
        'invoice'     => 'Fatura',
        'payment'     => 'Pagamento',
        'below-stock' => 'Abaixo do estoque',
    ],
    'filters' => [
        'waiting' => 'Aguardando fatura',
    ],
    'invoice-states' => [
        'waiting' => 'Aguardando fatura',
        'linked'  => 'Faturado',
    ],
    'payment-states' => [
        'unpaid'        => 'Não pago',
        'paid'          => 'Pago',
        'on_credit'     => 'A crédito',
        'with_security' => 'Com a segurança',
    ],
    'actions' => [
        'load-without-invoice' => [
            'label' => 'Carregar sem fatura',
            'notes' => 'Notas',
        ],
        'invoice' => [
            'label'        => 'Fazer fatura',
            'notification' => 'Fatura feita.',
        ],
    ],
    'reminder' => [
        'title' => 'Uma carga aguarda a fatura',
        'body'  => ':quantity sacos carregados para :driver (:vehicle) sem fatura. Abra Cargas no portão para fazê-la.',
    ],
];
