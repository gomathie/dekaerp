<?php

return [
    'model'      => 'بيع عند البوابة',
    'navigation' => [
        'title' => 'مبيعات البوابة',
    ],
    'columns' => [
        'date'      => 'التاريخ',
        'customer'  => 'العميل',
        'vehicle'   => 'المركبة',
        'sold'      => 'الأكياس المباعة',
        'loaded'    => 'الأكياس المحمّلة',
        'invoice'   => 'الفاتورة',
        'on-credit' => 'بالآجل',
    ],
    'filters' => [
        'to-load' => 'لم يُحمّل بعد',
    ],
    'actions' => [
        'load' => [
            'label'        => 'تحميل',
            'quantity'     => 'الأكياس المحمّلة الآن',
            'notification' => 'تم تحميل :quantity كيس.',
            'below-stock'  => 'حُمّل أكثر من المخزون المسجل. نزلت أحدث دفعة تحت الصفر؛ راجع سجلات الوردية.',
        ],
        'sell' => [
            'label'         => 'بيع عند البوابة',
            'customer'      => 'العميل',
            'customer-help' => 'اتركه فارغاً لسائق عابر.',
            'driver'        => 'السائق',
            'product'       => 'المنتج',
            'on-credit'     => 'بالآجل',
            'paid-into'     => 'دُفع إلى',
            'notification'  => 'تم تسجيل البيع وإصدار الفاتورة.',
        ],
    ],
];
