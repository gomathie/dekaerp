<?php

return [
    'idempotency' => [
        'conflict'     => 'Этот Idempotency-Key уже использован для другого запроса.',
        'key-too-long' => 'Заголовок Idempotency-Key может содержать не более 255 символов.',
    ],

    'approvals' => [
        'not-allowed'     => 'Вы не можете принимать решения по таким запросам.',
        'reason-required' => 'Укажите причину отказа.',
        'not-waiting'     => 'Этот запрос больше не ожидает решения.',
    ],
];
