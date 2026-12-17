<?php

return [
    'verify' => 'التحقق من Mobile Money',
    'errors' => [
        'no-cash-journal'     => 'ليس لدى هذه الشركة دفتر نقد.',
        'no-momo-journal'     => 'ليس لدى هذه الشركة دفتر Mobile Money.',
        'no-general-journal'  => 'ليس لدى هذه الشركة دفتر عام.',
        'no-receivable'       => 'ليس لدى هذه الشركة حساب مدين لعجز السائق.',
        'reference-required'  => 'أدخل مرجع Mobile Money.',
        'reference-used'      => 'مرجع Mobile Money هذا تم التحقق منه مسبقاً في هذه الشركة.',
        'not-pending'         => 'يمكن التحقق فقط من دفعة Mobile Money معلّقة.',
        'not-allowed'         => 'لا يمكنك التحقق من Mobile Money.',
        'other-company'       => 'هذا السجل يخص شركة أخرى.',
        'invoice-missing'     => 'فاتورة هذه الدفعة غير موجودة.',
        'payment-not-found'   => 'تعذر ربط الدفعة بهذا التحصيل. لم يُسجَّل أي شيء؛ حاول مرة أخرى.',
        'pending-not-posted'  => 'لا يمكن تأكيد دفعة Mobile Money معلّقة حتى يتحقق منها أمين الصندوق.',
    ],
];
