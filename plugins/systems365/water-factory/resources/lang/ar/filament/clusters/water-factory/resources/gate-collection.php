<?php

return [
    'model'      => 'أموال البوابة',
    'navigation' => [
        'title' => 'أموال البوابة',
    ],
    'columns' => [
        'collected-at' => 'وقت الاستلام',
        'held-by'      => 'بحوزة',
        'customer'     => 'العميل',
        'vehicle'      => 'المركبة',
        'method'       => 'طريقة الدفع',
        'reference'    => 'المرجع',
        'amount'       => 'المبلغ',
        'state'        => 'الحالة',
    ],
    'filters' => [
        'held' => 'لم يُسلَّم بعد',
    ],
    'states' => [
        'held'        => 'بحوزته',
        'handed_over' => 'سُلِّم',
    ],
    'methods' => [
        'cash' => 'نقداً',
        'momo' => 'Mobile Money',
    ],
    'reported-by-phone' => 'أُبلغ عنه هاتفياً',
    'actions'           => [
        'record' => [
            'label'          => 'تسجيل مال',
            'load'           => 'لأي تحميل',
            'held-by'        => 'المال بحوزة',
            'held-by-help'   => 'لحارس أبلغ هاتفياً. اتركه فارغاً إن كان المال معك.',
            'held-by-name'   => 'أو اسمه إن لم يكن له حساب',
            'notification'   => 'تم تسجيل المال.',
        ],
        'handover' => [
            'label'        => 'التسليم',
            'collections'  => 'المال المعدود',
            'counted'      => 'المبلغ المعدود',
            'notification' => 'تم التسليم.',
            'short'        => 'تم التسليم. كان العد ناقصاً؛ وهو في قائمة الفروقات.',
        ],
    ],
];
