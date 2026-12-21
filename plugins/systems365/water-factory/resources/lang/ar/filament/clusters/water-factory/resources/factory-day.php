<?php

return [
    'model'      => 'يوم المصنع',
    'navigation' => [
        'title' => 'أيام المصنع',
    ],
    'columns' => [
        'date'          => 'اليوم',
        'opening'       => 'الافتتاح',
        'produced'      => 'المُنتَج',
        'loaded-gate'   => 'المحمّل عند البوابة',
        'loaded-trucks' => 'المحمّل على الشاحنات',
        'expected'      => 'المتوقع على الأرض',
        'counted'       => 'المعدود على الأرض',
        'variance'      => 'الفرق',
    ],
    'actions' => [
        'close' => [
            'label'        => 'إغلاق اليوم',
            'figures'      => 'اليوم حتى الآن',
            'notification' => 'تم إغلاق اليوم.',
            'difference'   => 'تم إغلاق اليوم. العد يختلف بمقدار :variance كيس؛ وهو في قائمة الفروقات.',
        ],
    ],
];
