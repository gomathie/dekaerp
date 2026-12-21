<?php

return [
    'model'      => 'تحميل عند البوابة',
    'navigation' => [
        'title' => 'التحميلات عند البوابة',
    ],
    'columns' => [
        'loaded-at'   => 'وقت التحميل',
        'customer'    => 'العميل',
        'driver'      => 'السائق',
        'vehicle'     => 'المركبة',
        'quantity'    => 'الأكياس المحمّلة',
        'invoice'     => 'الفاتورة',
        'payment'     => 'الدفع',
        'below-stock' => 'تحت المخزون',
    ],
    'filters' => [
        'waiting' => 'بانتظار الفاتورة',
    ],
    'invoice-states' => [
        'waiting' => 'بانتظار الفاتورة',
        'linked'  => 'مفوتر',
    ],
    'payment-states' => [
        'unpaid'        => 'غير مدفوع',
        'paid'          => 'مدفوع',
        'on_credit'     => 'بالآجل',
        'with_security' => 'لدى الأمن',
    ],
    'actions' => [
        'load-without-invoice' => [
            'label' => 'تحميل بلا فاتورة',
            'notes' => 'ملاحظات',
        ],
        'invoice' => [
            'label'        => 'إصدار الفاتورة',
            'notification' => 'تم إصدار الفاتورة.',
        ],
    ],
    'reminder' => [
        'title' => 'تحميل ينتظر فاتورته',
        'body'  => 'حُمّل :quantity كيس لـ :driver (:vehicle) بلا فاتورة. افتح التحميلات عند البوابة لإصدارها.',
    ],
];
