<?php

return [
    'not-passed'         => 'لم يجتز: :checks.',
    'not-waiting'        => 'هذه الدفعة لا تنتظر فحصًا.',
    'own-order'          => 'تنشئ الوردية أمر الإنتاج الخاص بها. أرسل المنتج بدلًا من ذلك.',
    'shift-exists'       => 'هذه الوردية مسجلة بالفعل لذلك اليوم.',
    'material-not-used'  => 'إحدى المواد غير مستخدمة لهذا المنتج.',
    'material-missing'   => 'أدخل الكمية المستخدمة من: :products.',
    'key-required'       => 'أرسل ترويسة Idempotency-Key مع كل عملية كتابة.',
    'below-stock'        => 'تم التحميل بأكثر من المخزون المسجل؛ سيتحقق المكتب من العد.',
    'loaded-at-range'    => 'يجب أن يكون وقت التحميل خلال آخر 72 ساعة.',
    'collected-at-range' => 'يجب أن يكون وقت استلام المال خلال آخر 72 ساعة.',
    'difference-source'  => [
        'BagCheck'     => 'فحص الأكياس',
        'FactoryDay'   => 'يوم المصنع',
        'GateHandover' => 'التسليم',
    ],
];
