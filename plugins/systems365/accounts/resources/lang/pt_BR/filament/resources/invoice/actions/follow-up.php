<?php

return [
    'menu'                 => 'Lembretes',
    'stop'                 => 'Parar lembretes',
    'resume'               => 'Retomar lembretes',
    'stopped'              => 'Os lembretes automáticos estão parados para esta fatura.',
    'resumed'              => 'Os lembretes automáticos voltaram para esta fatura.',
    'expected'             => 'Data prevista de pagamento',
    'expected-description' => 'Quando o cliente disse que vai pagar. Aparece na fatura; deixe a data vazia para removê-la.',
    'saved'                => 'Data prevista de pagamento salva.',
    'refused'              => 'Você não pode alterar os lembretes desta fatura.',
    'note-too-long'        => 'A nota pode ter no máximo :max caracteres.',
    'date-before-invoice'  => 'A data prevista de pagamento não pode ser anterior à data da fatura.',
    'expected-on'          => 'O cliente prevê pagar em :date.',
    'stopped-badge'        => 'Lembretes parados',

    'fields' => [
        'date' => 'Data',
        'note' => 'Nota',
    ],

    'history' => [
        'stopped'          => 'Lembretes automáticos parados por :name.',
        'resumed'          => 'Lembretes automáticos retomados por :name.',
        'expected-set'     => 'Data prevista de pagamento definida para :date por :name.',
        'expected-cleared' => 'Data prevista de pagamento removida por :name.',
    ],
];
