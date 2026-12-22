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
        'undo' => [
            'label'        => 'Desfazer decisão',
            'reason'       => 'Por que a decisão está errada?',
            'notification' => 'Decisão desfeita. A diferença está aberta novamente.',
        ],
        'change' => [
            'label'        => 'Editar decisão',
            'notification' => 'Decisão alterada.',
        ],
    ],
];
