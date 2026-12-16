<?php

return [
    'navigation' => [
        'title' => 'إنتاج الوردية',
    ],
    'form' => [
        'fields' => [
            'produced-on'      => 'التاريخ',
            'shift-name'       => 'الوردية',
            'work-center'      => 'الخط',
            'product'          => 'المنتج',
            'good-bags'        => 'الأكياس الجيدة',
            'rejected-sachets' => 'الأكياس المرفوضة',
            'film-used'        => 'الفيلم المستخدم (كغ)',
            'film-lot'         => 'دفعة الفيلم',
            'packing-used'     => 'أكياس التعبئة المستخدمة',
            'labels-used'      => 'الملصقات المستخدمة',
            'downtime-minutes' => 'التوقف (دقائق)',
            'downtime-reason'  => 'سبب التوقف',
            'notes'            => 'ملاحظات',
            'state'            => 'الحالة',
            'lot'              => 'الدفعة',
            'order'            => 'أمر التصنيع',
        ],
    ],
    'table' => [
        'columns' => [
            'produced-on' => 'التاريخ',
            'shift-name'  => 'الوردية',
            'product'     => 'المنتج',
            'good-bags'   => 'الأكياس الجيدة',
            'lot'         => 'الدفعة',
            'state'       => 'الحالة',
        ],
    ],
    'infolist' => [
        'sections' => [
            'shift' => 'الوردية',
        ],
    ],
    'actions' => [
        'submit' => [
            'label'        => 'إرسال',
            'notification' => 'أُرسلت الوردية. الدفعة محجوزة لفحص الجودة.',
        ],
        'reverse' => [
            'label'        => 'عكس',
            'reason'       => 'السبب',
            'notification' => 'عُكست الوردية',
        ],
    ],
];
