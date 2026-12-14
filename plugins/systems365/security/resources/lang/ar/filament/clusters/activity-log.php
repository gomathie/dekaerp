<?php

return [
    'title'           => 'سجل النشاط',
    'navigation'      => 'سجل النشاط',
    'group'           => 'عام',
    'system'          => 'النظام',
    'by-support'      => ':name (بواسطة دعم DEKA: :support)',
    'export'          => 'تصدير',
    'export-complete' => 'ملف تصدير سجل النشاط جاهز: :count صف.',

    'columns' => [
        'when'    => 'متى',
        'who'     => 'من',
        'record'  => 'السجل',
        'action'  => 'الإجراء',
        'changes' => 'التغييرات',
    ],

    'filters' => [
        'record-type' => 'نوع السجل',
        'from'        => 'من',
        'until'       => 'إلى',
    ],

    'events' => [
        'created'                        => 'أُنشئ',
        'updated'                        => 'عُدّل',
        'deleted'                        => 'حُذف',
        'soft_deleted'                   => 'أُرشف',
        'hard_deleted'                   => 'حُذف',
        'restored'                       => 'استُعيد',
        'reset'                          => 'أعيد إلى المسودة',
        'cancelled'                      => 'أُلغي',
        'security-impersonation_started' => 'بدأ دخول الدعم',
        'security-impersonation_ended'   => 'انتهى دخول الدعم',
        'impersonation'                  => 'دخول الدعم',
    ],

    'impersonation-endings' => [
        'ended'   => 'أنهاه المسؤول',
        'expired' => 'انتهت المهلة (60 دقيقة)',
        'invalid' => 'انتهى: لم يعد الوصول مسموحًا',
        'logout'  => 'انتهى عند تسجيل الخروج',
    ],
];
