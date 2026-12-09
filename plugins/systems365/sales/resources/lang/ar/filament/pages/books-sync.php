<?php

return [
    'navigation' => 'Zoho Books',
    'title'      => 'Zoho Books',
    'intro'      => 'ما تؤكده أو تعدّله أو تحذفه في DEKA يُنسخ إلى Zoho Books تلقائياً. تعمل في DEKA، ولا شيء يعود من Zoho.',

    'connect' => [
        'heading' => 'ربط Zoho Books',
        'text'    => 'تسجّل الدخول في صفحة Zoho نفسها. لا يرى DEKA كلمة مرور Zoho أبداً. يُرسل العملاء وفواتير العملاء والمدفوعات المستلمة والمصروفات ابتداءً من اليوم.',
        'button'  => 'ربط Zoho Books',
    ],

    'organization' => [
        'heading' => 'أي مؤسسة؟',
        'text'    => 'حساب Zoho لديك فيه أكثر من مؤسسة. اختر المؤسسة التي ترسل إليها هذه الشركة.',
    ],

    'record' => [
        'label'          => 'Zoho Books',
        'sent'           => 'في Zoho Books',
        'waiting'        => 'في انتظار الإرسال',
        'failed'         => 'لم يُرسل إلى Zoho Books',
        'failed-because' => 'لم يُرسل إلى Zoho Books: :reason',
    ],

    'status' => [
        'connected' => 'متصل. الإرسال منذ :date.',
        'paused'    => 'تم بلوغ حد الطلبات في Zoho. يستمر الإرسال :time.',
        'broken'    => 'لم يعد Zoho يقبل تسجيل الدخول. اربط من جديد للمتابعة؛ لن يضيع شيء.',
    ],

    'counts' => [
        'sent-today' => 'أُرسل اليوم',
        'waiting'    => 'قيد الانتظار',
        'not-sent'   => 'لم يُرسل',
    ],

    'not-sent' => [
        'heading' => 'لم يُرسل إلى Zoho',
        'none'    => 'كل شيء موجود في Zoho.',
    ],

    'recent' => [
        'heading' => 'آخر ما أُرسل',
        'none'    => 'لم يُرسل شيء بعد.',
    ],

    'kinds' => [
        'customer' => 'عميل',
        'invoice'  => 'فاتورة',
        'payment'  => 'دفعة',
        'expense'  => 'مصروف',
    ],

    'states' => [
        'sent'    => 'أُرسل',
        'void'    => 'أُلغي',
        'deleted' => 'حُذف',
    ],

    'actions' => [
        'retry'              => 'إعادة المحاولة',
        'retry-all'          => 'إعادة محاولة الكل',
        'skip'               => 'استبعاد',
        'skip-confirm'       => 'استبعاد هذا السجل؟ لن يرسله DEKA. أدخله يدوياً في Zoho إن كان مكانه هناك.',
        'disconnect'         => 'قطع الربط',
        'disconnect-confirm' => 'قطع الربط مع Zoho Books؟ يتوقف DEKA عن الإرسال. ما هو موجود في Zoho يبقى.',
        'reconnect'          => 'الربط من جديد',
        'cancel'             => 'إلغاء',
    ],

    'notices' => [
        'connected'    => 'تم ربط Zoho Books.',
        'disconnected' => 'تم قطع الربط مع Zoho Books.',
        'retrying'     => 'جارٍ الإرسال من جديد.',
    ],

    'errors' => [
        'not-allowed'     => 'مدير الشركة فقط يستطيع إدارة الربط مع Zoho Books.',
        'not-configured'  => 'Zoho Books غير متاح بعد. اطلب من دعم DEKA تفعيله.',
        'state'           => 'تعذّرت مطابقة رد Zoho مع تسجيل دخولك. اضغط ربط مرة أخرى.',
        'cancelled'       => 'لم يكتمل تسجيل الدخول إلى Zoho.',
        'no-token'        => 'لم يمنح Zoho دخولاً دائماً. اضغط ربط مرة أخرى واسمح بالوصول.',
        'no-organization' => 'حساب Zoho هذا ليس فيه مؤسسة Zoho Books.',
        'organization'    => 'اختر إحدى المؤسسات المعروضة.',
        'sign-in'         => 'لم يعد Zoho يقبل تسجيل الدخول. اربط من جديد.',
        'limit'           => 'تم بلوغ حد الطلبات في Zoho.',
        'unavailable'     => 'لم يردّ Zoho. سيحاول DEKA مرة أخرى.',
        'refused'         => 'رفض Zoho هذا السجل.',
        'unexpected'      => 'حدث خطأ من جهتنا. تم إبلاغ دعم DEKA.',
        'currency'        => 'العملة ليست عملة الشركة. أدخله يدوياً في Zoho.',
        'contact'         => 'العميل بلا اسم.',
        'several-taxes'   => 'في أحد البنود أكثر من ضريبة. أدخله يدوياً في Zoho.',
        'tax'             => 'لا توجد في Zoho ضريبة باسم «:name». اجعل اسم الضريبة واحداً في النظامين ثم أعد المحاولة.',
        'account'         => 'لا يوجد في Zoho حساب باسم «:name». اجعل اسم الحساب واحداً في النظامين ثم أعد المحاولة.',
        'invoice-waiting' => 'الفاتورة :number ما زالت قيد الإرسال.',
        'invoice-missing' => 'الفاتورة :number غير موجودة في Zoho. أدخل الدفعة يدوياً في Zoho ثم استبعدها هنا.',
        'shared-payment'  => 'يشترك في دفعة واحدة في Zoho مع فواتير أخرى. عدّله يدوياً في Zoho.',
        'total'           => 'الإجمالي :deka في DEKA و :zoho في Zoho. راجع الخصم والضريبة ثم أعد المحاولة.',
        'other-organization' => 'هذه الشركة مرتبطة بمؤسسة أخرى في Zoho. اختر تلك المؤسسة أو تواصل مع دعم DEKA.',
    ],
];
