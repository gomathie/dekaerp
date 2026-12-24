<?php

return [
    'title'        => 'تتبع الشحنة',
    'loading'      => 'جارٍ تحميل شحنتك…',
    'shipment'     => 'الشحنة :number',
    'reference'    => 'مرجعك: :reference',
    'eta'          => 'التسليم المتوقع: :date',
    'delivered-at' => 'سُلّمت في :date',
    'history'      => 'التقدم',
    'no-history'   => 'لم يُسجَّل أي تقدم بعد.',

    'unavailable' => [
        'title'   => 'التتبع غير متاح',
        'message' => 'رابط التتبع هذا غير صالح أو انتهت صلاحيته. اطلب رابطًا جديدًا من المرسل.',
    ],

    'mail' => [
        'track' => 'تتبع شحنتك',
    ],

    'notices' => [
        'eta' => 'التسليم المتوقع: :date.',

        'dispatched' => [
            'title' => 'شحنتك :number في الطريق',
            'body'  => 'أرسلت :company شحنتك :number.',
        ],

        'out-for-delivery' => [
            'title' => 'شحنتك :number خرجت للتسليم',
            'body'  => 'شحنتك :number من :company خرجت للتسليم.',
        ],

        'delivered' => [
            'title' => 'تم تسليم شحنتك :number',
            'body'  => 'تم تسليم شحنتك :number من :company.',
        ],

        'failed' => [
            'title' => 'تعذّر علينا تسليم شحنتك :number',
            'body'  => 'تعذّر على :company تسليم شحنتك :number. سيتواصلون معك لترتيب التسليم.',
        ],
    ],

    'actions' => [
        'share' => [
            'label'        => 'رابط التتبع',
            'heading'      => 'إنشاء رابط تتبع؟',
            'description'  => 'يرى كل من لديه الرابط حالة هذه الشحنة وتقدمها، ولا يرى رسومها أو بضاعتها أو ملاحظاتها. يعمل لمدة :days يومًا. انسخه الآن: يُعرض مرة واحدة فقط.',
            'notification' => 'تم إنشاء رابط التتبع. انسخه الآن: يُعرض مرة واحدة فقط.',
            'whatsapp'      => 'مشاركة عبر واتساب',
            'whatsapp-text' => 'تتبّع شحنتك :reference هنا: :url',
        ],
    ],
];
