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
        'telematics-api-version'            => 'إصدار واجهة PILOT',
        'telematics-api-version-helper'     => 'تستخدم حسابات PILOT الإصدار v2 حتى الآن. اختر v3 فقط إذا منحك PILOT صلاحية v3.',
        'telematics-pilot-link'             => 'رابط PILOT',
        'telematics-pilot-link-helper'      => 'العنوان الذي تفتحه لتسجيل الدخول إلى PILOT، مثل https://pilot-gps.africa. تُقبل خوادم PILOT فقط.',
        'telematics-account'                => 'الحساب',
        'telematics-token'                  => 'رمز الوصول',
        'telematics-token-helper'           => 'أنشئ في Wialon رمزًا بصلاحية العرض والتتبع المباشر فقط، ويفضل لمستخدم منفصل. لا تعطِ رمزًا بصلاحية كاملة أبدًا.',
        'telematics-plate-field'            => 'حقل اللوحة',
        'telematics-plate-field-helper'     => 'اسم حقل ملف Wialon الذي يحمل رقم اللوحة. اتركه فارغًا لاستخدام registration_plate.',
        'telematics-allow-http'             => 'السماح باتصال HTTP غير المشفر',
        'telematics-allow-http-helper'      => 'تحذير: بدون HTTPS يُرسل اسم الحساب ورمز الدخول دون تشفير. فعّله فقط إذا لم تستجب المنصة عبر HTTPS.',
        'telematics-last-run'               => 'آخر مزامنة GPS',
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
            'label'        => 'مزامنة الآن',
            'heading'      => 'استيراد المركبات والمواقع من منصة GPS؟',
            'description'  => 'تُنشأ المركبات الموجودة في المنصة أو تُحدَّث في أسطول هذه الشركة، وتُحفظ آخر مواقعها. المركبة التي جاءت من المنصة ولم تعد فيها تُعطَّل ولا تُحذف أبدًا. لا تُمس المركبات المدخلة يدويًا.',
            'notification' => 'أُنشئ :created، حُدّث :updated، تُخطي :skipped، غير مدرجة :missing (تُركت كما هي)، حُفظ :positions موقعًا.',
            'error'        => 'فشلت مزامنة GPS',
        ],
    ],

    'notifications' => [
        'saved'              => 'تم حفظ الإعدادات',
        'connection-failed'  => 'لم يُحفظ: لم ينجح اختبار اتصال GPS',
        'connection-refused' => 'رفضت المنصة تسجيل الدخول. تحقق من الحساب وكلمة المرور.',
    ],

    'last-run' => [
        'never'   => 'لم تتم المزامنة بعد',
        'running' => 'جارية منذ :time',
        'done'    => 'اكتملت :time',
        'failed'  => 'فشلت :time: :message',
    ],
];
