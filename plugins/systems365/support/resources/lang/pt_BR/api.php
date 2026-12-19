<?php

return [
    'idempotency' => [
        'conflict'     => 'Esta Idempotency-Key já foi usada para outra solicitação.',
        'key-too-long' => 'O cabeçalho Idempotency-Key aceita no máximo 255 caracteres.',
    ],

    'approvals' => [
        'not-allowed'     => 'Você não pode decidir este tipo de solicitação.',
        'reason-required' => 'Informe por que está recusando.',
        'not-waiting'     => 'Esta solicitação não aguarda mais uma decisão.',
    ],
];
