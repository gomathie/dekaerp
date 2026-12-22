<?php

return [
    'model'      => 'فرق',
    'navigation' => [
        'title' => 'الفروقات',
    ],
    'columns' => [
        'kind'       => 'ماذا',
        'quantity'   => 'الكمية',
        'amount'     => 'المبلغ',
        'state'      => 'الحالة',
        'opened'     => 'تاريخ الاكتشاف',
        'decided-by' => 'قرره',
        'reason'     => 'السبب',
        'charged'    => 'محمّل على',
    ],
    'actions' => [
        'decide' => [
            'label'        => 'اتخاذ قرار',
            'decision'     => 'القرار',
            'write-off'    => 'شطبه',
            'charge'       => 'تحميله على شخص',
            'person'       => 'الشخص',
            'notification' => 'تم تسجيل القرار.',
        ],
        'undo' => [
            'label'        => 'التراجع عن القرار',
            'reason'       => 'لماذا القرار خاطئ؟',
            'notification' => 'تم التراجع عن القرار. الفرق مفتوح من جديد.',
        ],
        'change' => [
            'label'        => 'تعديل القرار',
            'notification' => 'تم تغيير القرار.',
        ],
    ],
];
