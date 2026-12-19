<?php

return [
    'idempotency' => [
        'conflict'     => 'Этот Idempotency-Key уже использован для другого запроса.',
        'key-too-long' => 'Заголовок Idempotency-Key может содержать не более 255 символов.',
    ],
];
