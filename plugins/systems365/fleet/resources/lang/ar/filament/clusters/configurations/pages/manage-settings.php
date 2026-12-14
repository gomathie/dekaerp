<?php

return [
    'navigation' => [
        'title' => 'الإعدادات',
    ],

    'title'      => 'إعدادات الأسطول',
    'subheading' => 'إعدادات :company. يُفعَّل الأسطول ويُعطَّل لكل شركة على حدة.',
    'no-company' => 'اختر شركة أولاً: إعدادات الأسطول خاصة بكل شركة.',

    'sections' => [
        'bookings'                 => 'الحجوزات',
        'status'                   => 'الحالة',
        'integrations'             => 'التتبع بنظام GPS',
        'integrations-description' => 'اربط منصة تتبع GPS لاستيراد مركباتك وآخر موقع لها.',
    ],

    'status' => [
        'enabled'  => 'الأسطول مفعّل لهذه الشركة',
        'disabled' => 'الأسطول معطّل لهذه الشركة',
    ],

    'fields' => [
        'booking-auto-approve-hours'        => 'الموافقة فوراً حتى (ساعات)',
        'booking-auto-approve-hours-helper' => 'اتركه فارغاً لإرسال كل حجز إلى معتمد. يُوافق فوراً على حجز مركبة محددة بهذه المدة أو أقل.',
        'booking-max-hours'                 => 'أطول حجز (ساعات)',
        'booking-max-hours-helper'          => 'اتركه فارغاً بلا حد.',
        'booking-no-show-minutes'           => 'عدم الحضور بعد (دقائق)',
        'booking-no-show-minutes-helper'    => 'يُلغى الحجز الذي لم يُستلم بعد هذه المدة من بدايته.',
        'booking-sms'                       => 'رسائل نصية للحجوزات',
        'booking-sms-helper'                => 'تُرسل فقط عبر مزود الرسائل الخاص بالشركة (صفحة الشركة › البريد والرسائل) إلى رقم الجوال في سجل الموظف.',
        'telematics-provider'               => 'منصة GPS',
        'telematics-provider-helper'        => 'منصة تتبع GPS التي تستخدمها هذه الشركة. اتركه فارغاً إن لم تستخدم أي منصة.',
        'telematics-server'                 => 'رابط الخادم',
        'telematics-server-helper'          => 'عنوان منصة GPS الخاصة بك.',
        'telematics-node'                   => 'العقدة',
        'telematics-node-helper'            => 'لـ PILOT فقط. اترك القيمة 1 ما لم يستخدم حسابك عقدة أخرى.',
        'telematics-username'               => 'اسم المستخدم',
        'telematics-password'               => 'كلمة المرور',
    ],

    'actions' => [
        'save' => 'حفظ',

        'enable' => [
            'label'        => 'تفعيل الأسطول',
            'heading'      => 'تفعيل الأسطول لهذه الشركة؟',
            'description'  => 'تصبح المركبات والسائقون متاحين لمستخدمي هذه الشركة الذين لديهم صلاحيات الأسطول.',
            'notification' => 'تم تفعيل الأسطول',
        ],

        'disable' => [
            'label'        => 'تعطيل الأسطول',
            'heading'      => 'تعطيل الأسطول لهذه الشركة؟',
            'description'  => 'يُخفى الأسطول ولا يمكن إضافة مركبات أو سائقين. تُحفظ البيانات، وإعادة التفعيل تعيد الوصول.',
            'notification' => 'تم تعطيل الأسطول',
        ],

        'telematics-sync' => [
            'label'        => 'مزامنة مركبات PILOT',
            'heading'      => 'استيراد المركبات من PILOT؟',
            'description'  => 'تُنشأ المركبات الموجودة في PILOT أو تُحدَّث في أسطول هذه الشركة. لا تُمس المركبات غير الموجودة في PILOT.',
            'notification' => 'أُنشئ :created، حُدّث :updated، تُخطي :skipped.',
            'error'        => 'فشلت مزامنة PILOT',
        ],
    ],

    'notifications' => [
        'saved' => 'تم حفظ الإعدادات',
    ],
];
