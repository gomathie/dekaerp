<?php

return [
    'idempotency' => [
        'conflict'     => 'This Idempotency-Key was already used for a different request.',
        'key-too-long' => 'The Idempotency-Key header may be at most 255 characters.',
    ],

    'approvals' => [
        'not-allowed'     => 'You may not decide this kind of request.',
        'reason-required' => 'Say why you refuse.',
        'not-waiting'     => 'This is not waiting for a decision any more.',
    ],
];
