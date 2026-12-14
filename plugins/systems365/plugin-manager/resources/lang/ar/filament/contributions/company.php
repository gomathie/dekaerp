<?php

return [
    'modules' => [
        'title'       => 'Plugins',
        'description' => 'Which installed plugins this company is entitled to. The same grants are managed from the Companies action on the Plugins page; enforcement is applied per plugin as it is rolled out.',
    ],

    'list' => [
        'modules' => 'الوحدات',
        'count'   => ':count من :total',
    ],

    'page' => [
        'heading'            => 'الوحدات',
        'description'        => 'فعّل وحدة أو أوقفها لهذه الشركة فقط. تبقى الوحدة التي تحتاجها وحدة أخرى مفعّلة.',
        'change'             => 'تغيير الوحدات',
        'change-description' => 'حدد الوحدات التي يمكن لهذه الشركة استخدامها.',
        'saved'              => 'تم حفظ الوحدات',
        'switch-on'          => 'متاح الآن: :modules. يبقى كل منها متوقفًا حتى يتم تشغيله من صفحة الإعدادات الخاصة به أثناء العمل في هذه الشركة.',
        'on'                 => 'مفعّلة',
        'off'                => 'موقوفة',
        'none'               => 'لا شيء',
        'card-title'         => ':count من :total مفعّلة',
        'card-cta'           => 'تغيير الوحدات',
    ],
];
