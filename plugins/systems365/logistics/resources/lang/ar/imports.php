<?php

return [
    'opened-at-cutover' => 'فُتح عند الانتقال (مستورد)، وهو بالفعل :state.',

    'errors' => [
        'finished'             => 'الصف :row: العمل منتهٍ أو ملغى. يُنقل العمل الجاري فقط.',
        'unknown-state'        => 'الصف :row: ":state" ليست حالة ممكنة لعمل مفتوح (:states).',
        'unknown-customer'     => 'الصف :row: لم يُعثر على جهة اتصال باسم ":customer" في هذه الشركة.',
        'ambiguous-customer'   => 'الصف :row: عدة جهات اتصال تطابق ":customer". استخدم مرجعها بدلاً من ذلك.',
        'duplicate'            => 'الصف :row: توجد بالفعل شحنة افتتاحية بالمرجع :reference لهذا العميل.',
        'unknown-service-type' => 'الصف :row: لم يُعثر على نوع خدمة باسم ":type".',
    ],
];
