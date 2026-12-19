<?php

return [
    'idempotency' => [
        'conflict'     => 'استُخدم مفتاح Idempotency-Key هذا من قبل لطلب آخر.',
        'key-too-long' => 'يجب ألا يتجاوز الترويسة Idempotency-Key ‏255 حرفًا.',
    ],

    'approvals' => [
        'not-allowed'     => 'لا يمكنك البت في هذا النوع من الطلبات.',
        'reason-required' => 'اذكر سبب الرفض.',
        'not-waiting'     => 'لم يعد هذا الطلب بانتظار قرار.',
    ],
];
