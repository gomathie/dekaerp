<?php

return [
    'title' => 'Fatura de fornecedor',

    'navigation' => [
        'title' => 'Faturas de fornecedor',
        'label' => 'Contas a pagar',
        'hint'  => 'Faturas que você pagará depois, e mercadorias para o estoque. Luz, aluguel ou uma fatura de fornecedor ainda não paga entram aqui.',
    ],

    'form' => [
        'biller'            => 'Emissor da fatura',
        'reference'         => 'Referência',
        'payment-reference' => 'Referência de pagamento',
        'date'              => 'Data',
    ],

    'actions' => [
        'open-product' => [
            'tooltip' => 'Abrir produto',
        ],
    ],
];
