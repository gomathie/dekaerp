<?php

return [
    'navigation' => [
        'title' => 'الفئات',
        'group' => 'المنتجات',
    ],

    'form' => [
        'sections' => [
            'inventory' => [
                'title' => 'المخزون',

                'fieldsets' => [
                    'logistics' => [
                        'title' => 'اللوجستيات',

                        'fields' => [
                            'routes' => 'المسارات',
                        ],
                    ],
                ],
            ],
        ],
    ],

    'infolist' => [
        'sections' => [
            'inventory' => [
                'title' => 'المخزون',

                'subsections' => [
                    'logistics' => [
                        'title' => 'اللوجستيات',

                        'entries' => [
                            'routes'     => 'مسارات المستودع',
                            'route_name' => 'اسم المسار',
                        ],
                    ],
                ],
            ],
        ],
    ],

    'costing' => [
        'title'       => 'التكلفة',
        'cost-method' => 'طريقة التكلفة',
        'inherited'   => 'مثل الفئة الأم (متوسط التكلفة إن لم تُحدد)',
        'help'        => 'تُستخدم عندما تقيّم الشركة المخزون مع كل حركة. يسري التغيير من الحركة التالية: يصبح المخزون المتوفر أول دفعة بمتوسط تكلفته الحالي.',

        'methods' => [
            'average' => 'متوسط التكلفة',
            'fifo'    => 'الوارد أولاً يصرف أولاً (FIFO)',
        ],
    ],
];
