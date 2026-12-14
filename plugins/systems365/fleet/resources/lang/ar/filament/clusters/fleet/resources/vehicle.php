<?php

return [
    'navigation' => [
        'title' => 'المركبات',
    ],

    'form' => [
        'fields' => [
            'registration-no'             => 'رقم التسجيل',
            'name'                        => 'الاسم',
            'company'                     => 'الشركة',
            'vehicle-type'                => 'نوع المركبة',
            'ownership'                   => 'الملكية',
            'carrier'                     => 'الناقل',
            'default-driver'              => 'السائق الافتراضي',
            'equipment'                   => 'معدات الصيانة',
            'telematics-device-ref'       => 'مرجع جهاز التتبع',
            'telematics-agent-id'         => 'معرّف الوكيل في منصة التتبع',
            'telematics-agent-id-helper'  => 'المعرّف الخاص بهذه المركبة في منصة التتبع، وهو ليس رقم IMEI للجهاز. تسميه PILOT معرّف الوكيل.',
            'capacity-kg'                 => 'سعة الوزن',
            'capacity-m3'                 => 'سعة الحجم',
            'is-active'                   => 'نشط',
            'is-bookable'                 => 'قابل للحجز',
            'is-bookable-helper'          => 'يمكن للموظفين طلب هذه المركبة في حجز مركبة. تبدأ المركبات القادمة من منصة GPS غير محددة.',
        ],
    ],

    'table' => [
        'columns' => [
            'registration-no'       => 'التسجيل',
            'name'                  => 'الاسم',
            'ownership'             => 'الملكية',
            'vehicle-type'          => 'النوع',
            'carrier'               => 'الناقل',
            'capacity-kg'           => 'السعة',
            'telematics-device-ref' => 'التتبع',
            'telematics-agent-id'   => 'وكيل التتبع',
            'company'               => 'الشركة',
            'is-active'             => 'نشط',
            'is-bookable'           => 'قابل للحجز',
        ],

        'filters' => [
            'ownership'    => 'الملكية',
            'vehicle-type' => 'نوع المركبة',
        ],
    ],

    'infolist' => [
        'sections' => [
            'general'      => 'المركبة',
            'capacity'     => 'السعة',
            'integrations' => 'عمليات التكامل',
        ],
    ],

    'actions' => [
        'import-maintenance-equipment' => [
            'label' => 'استيراد من معدات الصيانة',

            'fields' => [
                'equipment' => 'المعدة',
            ],

            'notification' => [
                'title' => 'اكتمل استيراد معدات الصيانة',
                'body'  => 'تم إنشاء :created وتخطي :skipped.',
            ],
        ],
    ],

    'downtime' => [
        'section'            => 'التوفر',
        'road-status'        => 'الحالة',
        'on-the-road'        => 'في الخدمة',
        'off-the-road-since' => 'متوقفة منذ :date (:reason)',
        'recent-periods'     => 'فترات التوقف الأخيرة',
        'no-periods'         => 'لم تُسجَّل متوقفة قط',
        'starts-at'          => 'من',
        'ends-at'            => 'إلى',
        'still-off'          => 'لا تزال متوقفة',
        'reason'             => 'السبب',
        'notes'              => 'ملاحظات',
        'actions'            => [
            'off-the-road' => [
                'label'        => 'خارج الخدمة',
                'heading'      => 'إخراج هذه المركبة من الخدمة',
                'description'  => 'سجّل متى ولماذا أصبحت المركبة غير صالحة للاستخدام. تُحتسب ضد التوفر حتى تعود إلى الخدمة.',
                'fields'       => [
                    'starts-at' => 'متوقفة منذ',
                    'reason'    => 'السبب',
                    'notes'     => 'ملاحظات',
                ],

                'notification' => 'تم تسجيل المركبة خارج الخدمة',
            ],

            'back-in-service' => [
                'label'        => 'العودة إلى الخدمة',
                'heading'      => 'إعادة هذه المركبة إلى الخدمة',
                'fields'       => [
                    'ends-at' => 'عادت إلى الخدمة في',
                ],

                'notification' => 'عادت المركبة إلى الخدمة',
            ],
        ],
    ],
];
