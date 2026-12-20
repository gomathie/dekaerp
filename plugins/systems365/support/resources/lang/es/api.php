<?php

return [
    'idempotency' => [
        'conflict'     => 'Esta Idempotency-Key ya se usó para otra solicitud.',
        'key-too-long' => 'El encabezado Idempotency-Key admite como máximo 255 caracteres.',
    ],

    'approvals' => [
        'not-allowed'     => 'No puede decidir este tipo de solicitud.',
        'reason-required' => 'Indique por qué la rechaza.',
        'not-waiting'     => 'Esta solicitud ya no espera una decisión.',
    ],
];
