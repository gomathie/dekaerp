<?php

$dateFilters = [
    'from'    => 'من',
    'until'   => 'حتى',
    'between' => 'من :from إلى :until',
    'since'   => 'من :from',
    'up-to'   => 'حتى :until',
];

/*
 * Vehicle and driver trip history are the same table with a different filter in
 * front, so they share their column and filter labels rather than keeping two
 * copies to drift apart. TripHistoryExporter labels its file from the
 * vehicle-trips keys whichever page it was started from, which is only correct
 * while the two sets are identical - keep them so.
 */
$tripColumns = [
    'reference' => 'الرحلة',
    'vehicle'   => 'المركبة',
    'driver'    => 'السائق',
    'state'     => 'الحالة',
    'started'   => 'بدأت',
    'ended'     => 'انتهت',
    'shipments' => 'الشحنات',
    'distance'  => 'المسافة',
];

$tripFilters = $dateFilters + [
    'vehicle' => 'المركبة',
    'driver'  => 'السائق',
    'state'   => 'الحالة',
];

return [
    'export'          => 'تصدير',
    'export-complete' => 'تم تصدير :count صف.',

    'shipment-register' => [
        'title'  => 'سجل الشحنات',
        'export' => 'تصدير إلى إكسل',

        'columns' => [
            'reference'   => 'الشحنة',
            'customer'    => 'العميل',
            'state'       => 'الحالة',
            'origin'      => 'من',
            'destination' => 'إلى',
            'expected'    => 'المتوقع',
            'delivered'   => 'تم التسليم',
            'company'     => 'الشركة',
        ],

        'filters' => $dateFilters + [
            'state'    => 'الحالة',
            'customer' => 'العميل',
        ],
    ],

    'delivery-performance' => [
        'title'      => 'أداء التسليم',
        'subheading' => 'يُقاس مقابل تاريخ التسليم المتوقع. لا تُقيّم الشحنات التي ليس لها تاريخ متوقع.',
        'export'     => 'تصدير إلى إكسل',

        'columns' => [
            'reference' => 'الشحنة',
            'customer'  => 'العميل',
            'expected'  => 'المتوقع',
            'delivered' => 'تم التسليم',
            'outcome'   => 'النتيجة',
            'delay'     => 'مدة التأخير',
        ],

        'outcomes' => [
            'on-time'      => 'في الموعد',
            'late'         => 'متأخر',
            'failed'       => 'فشل',
            'overdue'      => 'متجاوز للموعد',
            'pending'      => 'قيد التنفيذ',
            'not-measured' => 'لم يُحدد موعد',
        ],

        'filters' => $dateFilters + [
            'customer'    => 'العميل',
            'late-only'   => 'المتأخرة فقط',
            'failed-only' => 'الفاشلة فقط',
        ],
    ],

    'profitability' => [
        'title'      => 'ربحية الشحنة',
        'subheading' => 'الرسوم القابلة للفوترة مقابل التكاليف المعتمدة، كل منها بعملة الشحنة. لا تُحتسب التكاليف المسودة.',
        'export'     => 'تصدير إلى إكسل',

        'columns' => [
            'reference' => 'الشحنة',
            'customer'  => 'العميل',
            'revenue'   => 'الإيرادات',
            'costs'     => 'التكاليف',
            'margin'    => 'الهامش',
            'currency'  => 'العملة',
        ],

        'filters' => $dateFilters + [
            'customer'     => 'العميل',
            'loss-making'  => 'الخاسرة فقط',
        ],
    ],

    'vehicle-trips' => [
        'title'   => 'سجل رحلات المركبة',
        'export'  => 'تصدير إلى إكسل',
        'columns' => $tripColumns,
        'filters' => $tripFilters,
    ],

    'driver-trips' => [
        'title'   => 'سجل رحلات السائق',
        'export'  => 'تصدير إلى إكسل',
        'columns' => $tripColumns,
        'filters' => $tripFilters,
    ],

    'fleet-utilisation' => [
        'title'        => 'استخدام الأسطول',
        'subheading'   => 'لكل مركبة في الفترة المختارة، أو آخر 30 يومًا إذا لم تُحدَّد تواريخ. يذكر كل رقم مصدره؛ والبيانات الناقصة تظهر كغير مقيسة، وليس 0 أبدًا.',
        'fleet-total'  => 'الأسطول كله',
        'period'       => 'من :from إلى :until',
        'not-measured' => 'غير مقيس',
        'filters'      => $dateFilters + [
            'vehicle-type' => 'نوع المركبة',
        ],

        'columns' => [
            'vehicle'         => 'المركبة',
            'availability'    => 'التوفر',
            'utilisation'     => 'الاستخدام',
            'load_factor'     => 'معامل التحميل',
            'empty_running'   => 'السير فارغًا',
            'productive_time' => 'الوقت المنتج',
            'on_time'         => 'في الموعد',
            'trips'           => 'الرحلات',
            'km'              => 'كم',
        ],

        'sources' => [
            'none'            => 'غير مقيس',
            'availability'    => 'سجلات التوقف',
            'utilisation'     => ':deployed من :available يومًا فيها رحلة',
            'load-factor'     => 'وزن الشحنات أو حجمها',
            'empty-running'   => 'تقدير من فروق عداد المسافة',
            'productive-time' => 'مدة الرحلات، تقديرية',
            'on-time'         => ':count عمليات تسليم بموعد موعود',
            'trips'           => 'بدأت في الفترة',
            'km'              => 'عداد المسافة',
            'km-partly'       => 'عداد المسافة؛ :count رحلات غير مقيسة',
        ],
    ],
];
