<?php

return [
    'errors' => [
        'unknown-source'  => 'مصدر الملف هذا غير مدعوم.',
        'empty'           => 'الملف فارغ.',
        'no-columns'      => 'لم يُعثر على أي عمود معروف في الصف الأول. الأعمدة المتوقعة: :columns.',
        'missing-columns' => 'هذه الأعمدة المطلوبة مفقودة: :columns.',
        'max-rows'        => 'قُرئت أول :max صفوف فقط. قسّم الملف وارفع الباقي.',
        'formula'         => 'الصف :row: الخلية :column تبدأ كصيغة جدول بيانات ولم تُستورد.',
        'row'             => 'الصف :row: :reason',
    ],

    'action' => [
        'label'          => 'استيراد',
        'heading'        => 'استيراد من جدول بيانات',
        'description'    => 'ارفع قالب DEKA أو تصدير ERPNext أو تصدير Odoo (CSV أو Excel)، حتى :max صف. تُتخطى الصفوف التي بها مشكلة وتُدرج برقمها.',
        'submit'         => 'استيراد',
        'source'         => 'مصدر الملف',
        'file'           => 'الملف',
        'file-helper'    => 'الأعمدة المطلوبة: :columns.',
        'download-csv'   => 'تنزيل القالب (CSV)',
        'download-excel' => 'تنزيل القالب (Excel)',

        'sources' => [
            'deka'    => 'قالب DEKA',
            'erpnext' => 'تصدير ERPNext',
            'odoo'    => 'تصدير Odoo',
        ],

        'notifications' => [
            'unreadable'       => 'تعذّرت قراءة الملف المرفوع.',
            'refused'          => 'غير مسموح لك باستيراد هذه السجلات في هذه الشركة.',
            'nothing-imported' => 'لم يُستورد شيء.',
            'imported'         => 'استُورد :count سجل.',
            'skipped'          => 'تُخطي :count صف:',
            'more-errors'      => '… و:count أخرى.',
        ],
    ],
];
