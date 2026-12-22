<?php

return [
    'model'      => 'Diferença',
    'navigation' => [
        'title' => 'Diferenças',
    ],
    'columns' => [
        'kind'       => 'O quê',
        'quantity'   => 'Quantidade',
        'amount'     => 'Valor',
        'state'      => 'Situação',
        'opened'     => 'Encontrada',
        'decided-by' => 'Decidido por',
        'reason'     => 'Motivo',
        'charged'    => 'Cobrado de',
    ],
    'actions' => [
        'decide' => [
            'label'        => 'Decidir',
            'decision'     => 'Decisão',
            'write-off'    => 'Baixar como perda',
            'charge'       => 'Cobrar de uma pessoa',
            'person'       => 'Pessoa',
            'notification' => 'Decisão registrada.',
        ],
    ],
];
