<?php

return [
    'idempotency' => [
        'conflict'     => 'Cette Idempotency-Key a déjà servi pour une autre demande.',
        'key-too-long' => 'L’en-tête Idempotency-Key ne peut pas dépasser 255 caractères.',
    ],

    'approvals' => [
        'not-allowed'     => 'Vous ne pouvez pas décider de ce type de demande.',
        'reason-required' => 'Indiquez pourquoi vous refusez.',
        'not-waiting'     => 'Cette demande n\'attend plus de décision.',
    ],
];
