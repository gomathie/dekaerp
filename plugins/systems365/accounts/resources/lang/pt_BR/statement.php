<?php

return [
    'title'    => 'Extrato do cliente',
    'customer' => 'Cliente: :name',
    'as-of'    => 'Em :date',
    'currency' => 'Moeda: :currency',
    'total'    => 'Total devido',
    'empty'    => 'Nada em aberto: este cliente não deve nada.',
    'ageing'   => 'Vencimentos',
    'note'     => 'Faturas aumentam o saldo; notas de crédito e pagamentos ainda não conciliados o reduzem.',
    'file'     => 'extrato-:name',

    'columns' => [
        'date'         => 'Data',
        'number'       => 'Número',
        'due'          => 'Vencimento',
        'days-overdue' => 'Dias de atraso',
        'amount'       => 'Valor',
        'balance'      => 'Saldo devedor',
    ],

    'buckets' => [
        'current'  => 'A vencer',
        'period_1' => '1–30 dias',
        'period_2' => '31–60 dias',
        'period_3' => '61–90 dias',
        'older'    => 'Mais de 90 dias',
        'total'    => 'Total',
    ],
];
