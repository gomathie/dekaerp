<?php

return [
    'navigation' => [
        'title' => 'الإقفال',
    ],
    'title' => 'إقفال رحلة',
    'fields' => [
        'trip'      => 'الرحلة',
        'invoice'   => 'الفاتورة',
        'method'    => 'الطريقة',
        'amount'    => 'المبلغ',
        'reference' => 'مرجع Mobile Money',
        'counted'   => 'النقد المعدود',
        'key'       => 'مفتاح الإرسال',
    ],
    'methods' => [
        'cash'   => 'نقد',
        'momo'   => 'Mobile Money',
        'credit' => 'آجل',
    ],
    'actions' => [
        'close' => 'إقفال الرحلة',
    ],
    'notifications' => [
        'closed' => 'تم إقفال الرحلة.',
    ],
];
