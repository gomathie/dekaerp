<?php

return [
    'errors' => [
        'not-configured'   => 'لا توجد منصة GPS معدّة لهذه الشركة.',
        'address-refused'  => 'هذا العنوان غير مسموح. استخدم عنوان HTTPS الخاص بالمنصة.',
        'sign-in-failed'   => 'رفضت منصة GPS تسجيل الدخول. تحقق من بيانات الحساب.',
        'http-error'       => 'ردّت منصة GPS بخطأ (HTTP :status).',
        'invalid-response' => 'أرسلت منصة GPS ردًا لا يستطيع DEKA قراءته.',
        'platform-error'   => 'أبلغت منصة GPS عن خطأ (الرمز :code).',
        'too-frequent'     => 'طلبت منصة GPS الإبطاء. سيحاول DEKA لاحقًا.',
        'unreachable'      => 'تعذّر الوصول إلى منصة GPS.',
    ],
];
