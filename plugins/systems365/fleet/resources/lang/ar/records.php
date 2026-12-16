<?php

return [
    'navigation' => [
        'documents' => 'المستندات',
        'fuel'      => 'سجل الوقود',
        'services'  => 'سجل الصيانة',
    ],

    'models' => [
        'document'      => 'مستند',
        'fuel-entry'    => 'تعبئة وقود',
        'service-entry' => 'صيانة',
    ],

    'fields' => [
        'subject'           => 'لـ',
        'subject-vehicle'   => 'مركبة',
        'subject-driver'    => 'سائق',
        'vehicle'           => 'المركبة',
        'driver'            => 'السائق',
        'type'              => 'النوع',
        'number'            => 'الرقم',
        'issued-at'         => 'تاريخ الإصدار أو البدء',
        'expires-at'        => 'تاريخ الانتهاء',
        'expires-at-helper' => 'اتركه فارغًا إذا كان لا ينتهي.',
        'file'              => 'نسخة ممسوحة أو صورة',
        'open-file'         => 'فتح',
        'notes'             => 'ملاحظات',
        'contract'          => 'تكلفة العقد',
        'contract-helper'   => 'لعقد تأجير أو إيجار أو تأمين يُدفع كل شهر أو كل سنة. إذا كانت الشركة تستخدم اللوجستيات، تُسجَّل كل فترة كمصروف على المركبة.',
        'recurring-amount'  => 'المبلغ لكل فترة',
        'period'            => 'كل',
        'company'           => 'الشركة',
        'filled-at'         => 'وقت التعبئة',
        'fuel-type'         => 'الوقود',
        'litres'            => 'لترات',
        'amount'            => 'المبلغ المدفوع',
        'odometer'          => 'العداد (كم)',
        'odometer-helper'   => 'القراءة على لوحة القيادة. لا يمكن أن تكون أقل من آخر قراءة.',
        'station'           => 'المحطة',
        'receipt'           => 'الإيصال',
        'co2'               => 'CO2 (كغ)',
        'consumption'       => 'لتر/100 كم',
        'consumption-help'  => 'اللترات المعبأة منذ آخر تعبئة مع قراءة العداد، لكل 100 كم. دقيق عندما يكون الخزان ممتلئاً في التعبئتين.',
        'expense'           => 'مسجل كمصروف',
        'serviced-at'       => 'التاريخ',
        'description'       => 'العمل المنجز',
        'vendor'            => 'الورشة',
        'started-at'        => 'من',
        'ended-at'          => 'إلى',
        'planned'           => 'مخطط',
        'trip'              => 'الرحلة',
    ],

    'status' => [
        'expired'   => 'منتهي',
        'expiring'  => 'ينتهي قريبًا',
        'valid'     => 'ساري',
        'no-expiry' => 'لا ينتهي',
    ],

    'filters' => [
        'attention' => 'يحتاج إلى متابعة',
    ],

    'widget' => [
        'expired'              => 'مستندات منتهية',
        'expired-description'  => 'لم تُستبدل بعد بمستند أحدث',
        'expiring'             => 'تنتهي قريبًا',
        'expiring-description' => 'ضمن مهلة التنبيه في إعدادات الأسطول',
        'missing'              => 'لا شيء في الملف',
        'missing-description'  => 'مركبات وسائقون نشطون بلا أي مستند',
    ],

    'overview' => [
        'expired'  => '{1} :count مستند مركبة أو سائق منتهي|[2,*] :count مستندات مركبات أو سائقين منتهية',
        'expiring' => '{1} :count مستند مركبة أو سائق ينتهي قريبًا|[2,*] :count مستندات مركبات أو سائقين تنتهي قريبًا',
    ],

    'checker' => [
        'expired'  => ':subject: انتهى :type في :date.',
        'expiring' => ':subject: ينتهي :type في :date.',
        'vehicle'  => 'المركبة :name',
        'driver'   => 'السائق :name',
    ],

    'assignments' => [
        'title'       => 'السائقون',
        'current'     => 'السائق الحالي',
        'nobody'      => 'لا أحد معيّن',
        'assign'      => 'تعيين سائق',
        'plan'        => 'جدولة سائق',
        'from'        => 'يتسلم من',
        'start'       => 'ابدأ الآن',
        'end'         => 'إنهاء',
        'planned'     => 'مخطط',
        'on-the-road' => 'ما زال يقود',
        'saved'       => 'تم حفظ سجل السائقين',
    ],

    'odometer' => [
        'title'   => 'العداد والسائق',
        'empty'   => 'لا توجد قراءات عداد بعد.',
        'at'      => 'متى',
        'source'  => 'المصدر',
        'sources' => [
            'fuel'    => 'وقود',
            'service' => 'صيانة',
            'booking' => 'حجز',
            'trip'    => 'رحلة',
        ],
    ],

    'settings' => [
        'section'           => 'المستندات',
        'alert-days'        => 'التنبيه قبل الانتهاء (أيام)',
        'alert-days-helper' => 'المستند الذي ينتهي خلال هذا العدد من الأيام يظهر كمنتهٍ قريبًا.',
    ],

    'errors' => [
        'document-one-subject'          => 'اختر مركبة واحدة أو سائقًا واحدًا لهذا المستند.',
        'document-type-mismatch'        => 'هذا النوع من المستندات لا يخص تلك المركبة أو ذلك السائق.',
        'document-expires-before-issue' => 'لا يمكن أن يسبق تاريخ الانتهاء تاريخ الإصدار.',
        'contract-not-allowed'          => 'لا يمكنك تحديد مبالغ العقود أو تغييرها.',
        'contract-amount'               => 'يجب أن يكون المبلغ لكل فترة أكبر من صفر.',
        'contract-period'               => 'اختر عدد مرات دفع العقد.',
        'file-type'                     => 'ارفع ملف PDF أو JPEG أو PNG أو WebP بحجم 10 ميغابايت كحد أقصى.',
        'assignment-open'               => ':driver ما زال يقود هذه المركبة. أنهِ ذلك أولًا.',
        'assignment-ends-before-start'  => 'لا يمكن أن تسبق النهاية البداية.',
        'assignment-future'             => 'هذا الوقت في المستقبل. استخدم جدولة سائق لسائق قادم.',
        'other-company'                 => 'هذا السجل يخص شركة لا تعمل فيها.',
        'vehicle-required'              => 'اختر مركبة أولًا.',
        'fuel-type'                     => 'اختر الوقود.',
        'service-description'           => 'صف العمل المنجز.',
        'date-in-future'                => 'لا يمكن أن يكون التاريخ في المستقبل.',
        'number'                        => 'أدخل رقمًا لا يقل عن :min.',
        'odometer-invalid'              => 'أدخل قراءة عداد صحيحة بالكيلومتر.',
        'odometer-lower'                => 'قراءة العداد :reading كم أقل من آخر قراءة، :last كم في :date (:source). تحقق من الرقم.',
        'cost-has-expense'              => 'هذا الإدخال مسجل كمصروف في اللوجستيات، لذا لا يمكن حذفه هنا.',
    ],

    'enums' => [
        'document-type' => [
            'insurance'      => 'تأمين',
            'roadworthiness' => 'الفحص الفني',
            'permit'         => 'تصريح',
            'contract'       => 'عقد تأجير أو إيجار',
            'other'          => 'أخرى',
            'licence'        => 'رخصة قيادة',
            'medical'        => 'شهادة طبية',
        ],
        'contract-period' => [
            'monthly' => 'شهر',
            'yearly'  => 'سنة',
        ],
        'fuel-type' => [
            'diesel' => 'ديزل',
            'petrol' => 'بنزين',
            'lpg'    => 'غاز البترول المسال',
        ],
    ],
];
