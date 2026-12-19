<?php

return [
    'idempotency' => [
        'conflict'     => 'This Idempotency-Key was already used for a different request.',
        'key-too-long' => 'The Idempotency-Key header may be at most 255 characters.',
    ],
];
