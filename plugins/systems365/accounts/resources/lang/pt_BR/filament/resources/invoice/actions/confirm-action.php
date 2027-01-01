<?php

return [
    'title' => 'Confirmar',

    'currency-summary' => [
        'total'       => 'Total :amount = :value à taxa de :rate.',
        'rate-date'   => 'Esta taxa é de :date (a data do documento), não de hoje.',
        'question'    => 'Confirmar e lançar?',
        'latest'      => 'Na taxa mais recente, :rate de :date, seria :value.',
        'use-latest'  => 'Lançar na taxa mais recente',
        'latest-note' => 'Lançado na taxa mais recente, :rate de :date, em vez da taxa da data do documento.',
    ],

    'unused-credit' => [
        'question'   => 'Este cliente tem :amount sem uso. Aplicar?',
        'apply'      => 'Aplicar',
        'dont-apply' => 'Não aplicar',
    ],

    'duplicate-reference' => 'A fatura :names deste fornecedor já tem a referência “:reference”. Pode ser a mesma fatura lançada duas vezes. Confirmar mesmo assim?',

    'notification' => [
        'error' => [
            'title' => 'Erro na confirmação',
        ],
    ],
];
