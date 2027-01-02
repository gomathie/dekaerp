<?php

return [
    'navigation' => [
        'title' => 'إنتاج الوردية',
    ],
    'form' => [
        'fields' => [
            'produced-on'       => 'التاريخ',
            'shift-name'        => 'الوردية',
            'work-center'       => 'الخط',
            'product'           => 'المنتج',
            'good-bags'         => 'الأكياس الجيدة',
            'rejected-sachets'  => 'الأكياس المرفوضة',
            'film-used'         => 'الفيلم المستخدم (كغ)',
            'film-lot'          => 'دفعة الفيلم',
            'packing-used'      => 'أكياس التعبئة المستخدمة',
            'packaging-waste'   => 'أكياس خارجية تالفة',
            'from-register'     => 'يُملأ من سجل عمال التعبئة.',
            'labels-used'       => 'الملصقات المستخدمة',
            'downtime-minutes'  => 'التوقف (دقائق)',
            'downtime-reason'   => 'سبب التوقف',
            'notes'             => 'ملاحظات',
            'state'             => 'الحالة',
            'started-by'        => 'بدأها',
            'started-at'        => 'بدأت في',
            'lot'               => 'الدفعة',
            'order'             => 'أمر التصنيع',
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
        'materials' => [
            'issued'   => 'الأكياس المسلّمة',
            'expected' => 'الأكياس المتوقع إرجاعها',
            'check'    => 'آخر فحص للأكياس',
            'none'     => 'لا يوجد فحص للأكياس بعد',
            'variance' => 'الفرق',
        ],
        'sections' => [
            'materials' => 'المواد وفحص الأكياس',
            'shift'     => 'الوردية',
        ],
    ],
    'actions' => [
        'issue-materials' => [
            'label'        => 'تسليم المواد',
            'heading'      => 'تسليم المواد',
            'description'  => 'ينقل لفات الفيلم والأكياس الخارجية من المخزن إلى أرضية الإنتاج.',
            'bags'         => 'الأكياس الخارجية',
            'rolls'        => 'لفات الفيلم',
            'notification' => 'تم تسليم المواد',
        ],
        'return-materials' => [
            'label'          => 'استلام الأكياس المرتجعة',
            'heading'        => 'عدّ الأكياس التي عادت',
            'description'    => 'الأكياس المتوقع إرجاعها: :expected',
            'bags'           => 'الأكياس المعدودة عند الإرجاع',
            'rolls'          => 'لفات الفيلم غير المستخدمة المرتجعة',
            'notification'   => 'تم تسجيل الإرجاع. فرق الأكياس: :variance',
            'notification-0' => 'تم تسجيل الإرجاع. عدد الأكياس مطابق.',
        ],
        'submit' => [
            'label'        => 'إرسال',
            'notification' => 'أُرسلت الوردية. الدفعة محجوزة لفحص الجودة.',
            'notification-ready' => 'تم إرسال الوردية. الأكياس جاهزة للبيع.',
        ],
        'reverse' => [
            'label'        => 'عكس',
            'reason'       => 'السبب',
            'notification' => 'عُكست الوردية',
        ],
    ],
    'register' => [
        'title'  => 'سجل عمال التعبئة',
        'fields' => [
            'bagger'          => 'عامل التعبئة',
            'assigned'        => 'الأكياس المسلّمة',
            'unused-returned' => 'الأكياس غير المستخدمة المرتجعة',
            'finished'        => 'الجاهزة',
            'exchanged'       => 'الأكياس التالفة المستبدلة',
            'exchanged-help'  => 'للعلم فقط: يُستخدم عدد التالف في الوردية.',
        ],
        'exchanges-warning' => 'الأكياس المستبدلة أكثر من عدد التالف في الوردية. راجع أحدهما.',
        'actions'           => [
            'add' => 'إضافة عامل تعبئة',
        ],
    ],
];
