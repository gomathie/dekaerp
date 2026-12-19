<?php

return [
    'title'          => 'طباعة وإرسال',
    'confirms-draft' => 'الإرسال يؤكد هذه الفاتورة: تخرج من المسودة وتحصل على رقمها.',

    'modal' => [
        'title' => 'معاينة الفاتورة',

        'form' => [
            'partners'         => 'العميل',
            'subject'          => 'الموضوع',
            'description'      => 'الوصف',
            'files'            => 'المرفق',
            'attach-pdf'       => 'إرفاق الفاتورة بصيغة PDF',
            'attach-statement' => 'إرفاق كشف حساب العميل',
            'copy-me'          => 'أرسل لي نسخة (:email)',
        ],

        'action' => [
            'submit' => [
                'title' => 'إرسال',
            ],
        ],

        'notification' => [
            'invoice-sent' => [
                'title'   => 'تم إرسال الفاتورة',
                'body'    => 'تم إرسال الفاتورة بنجاح.',
                'sent-to' => 'تم الإرسال إلى :recipients.',
            ],

            'no-recipient' => [
                'title' => 'لم يُرسل شيء',
                'body'  => 'لا يملك أي من جهات الاتصال المختارة عنوان بريد إلكتروني. أضف عنوانًا لجهة الاتصال أو اختر جهة اتصال أخرى.',
            ],
        ],
    ],

    'message' => [
        'subject'   => 'فاتورة :partner (المرجع :number)',
        'greeting'  => 'عزيزي :name،',
        'body'      => 'فاتورتك :number من :company بمبلغ :amount متاحة الآن. يرجى ترتيب الدفع في أقرب وقت ممكن.',
        'bank'      => 'عند الدفع، يرجى ذكر المرجع :number للحساب :account.',
        'questions' => 'إذا كانت لديك أي أسئلة، فلا تتردد في التواصل معنا.',
        'regards'   => 'مع أطيب التحيات،',
    ],

    'card' => [
        'invoice'      => 'فاتورة :number',
        'amount'       => 'المبلغ',
        'balance'      => 'الرصيد المستحق',
        'invoice-date' => 'تاريخ الفاتورة',
        'due-date'     => 'تاريخ الاستحقاق',
    ],
];
