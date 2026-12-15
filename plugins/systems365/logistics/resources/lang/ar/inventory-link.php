<?php

return [
    'actions' => [
        'from-delivery' => [
            'label'        => 'من عملية تسليم',
            'notification' => 'تم إنشاء الشحنة من عملية التسليم.',
        ],
        'trip-from-deliveries' => [
            'label'        => 'رحلة من عمليات تسليم',
            'notification' => 'تم إنشاء الرحلة بعمليات التسليم المختارة.',
        ],
        'add-deliveries' => [
            'label'        => 'إضافة عمليات تسليم',
            'notification' => 'تمت إضافة عمليات التسليم إلى الرحلة.',
        ],
    ],

    'fields' => [
        'delivery'        => 'عملية التسليم',
        'deliveries'      => 'عمليات التسليم',
        'deliveries-help' => 'عمليات تسليم جاهزة أو منجزة وليست على أي شحنة بعد.',
    ],

    'columns' => [
        'loading-order' => 'ترتيب التحميل',
    ],

    'refused'        => 'تعذّر تنفيذ ذلك',
    'event-note'     => 'أُنشئت من عملية التسليم :delivery.',
    'delivered-note' => 'تم تسليم الشحنة :shipment في :date.',

    'refusals' => [
        'not-found'          => 'لم يتم العثور على عملية التسليم هذه.',
        'not-a-delivery'     => 'هذه العملية ليست تسليمًا إلى عميل.',
        'not-ready'          => 'عملية التسليم :delivery حالتها :state. لا يمكن شحن إلا عملية تسليم جاهزة أو منجزة.',
        'already-shipped'    => 'عملية التسليم :delivery موجودة بالفعل على الشحنة :shipment.',
        'no-customer'        => 'عملية التسليم :delivery ليس لها عميل.',
        'none-chosen'        => 'اختر عملية تسليم واحدة على الأقل.',
        'other-company'      => 'عملية التسليم :delivery تابعة لشركة أخرى.',
        'trip-closed'        => 'الرحلة :trip غادرت بالفعل. لا يمكن إضافة عمليات تسليم إلا إلى رحلة مخططة أو مسندة.',
        'crew-other-company' => 'يجب أن تكون المركبة والمقطورة والسائق تابعة لشركة الرحلة.',
    ],
];
