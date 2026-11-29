<?php

return [
    'title' => 'Fatura de fornecedor',

    'navigation' => [
        'title' => 'Faturas de fornecedor',
        'label' => 'Faturas de fornecedor (pagar depois)',
        'hint'  => 'Faturas de fornecedores que você paga depois. Registre o pagamento quando pagar.',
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
