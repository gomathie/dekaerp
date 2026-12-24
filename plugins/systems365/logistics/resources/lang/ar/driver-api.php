<?php

// Driver phone API (2026-12-23).
return [
    'errors' => [
        'not-your-trip'    => 'هذه الرحلة ليست رحلتك.',
        'trip-closed'      => 'هذه الرحلة منتهية أو ملغاة.',
        'stop-not-on-trip' => 'هذه المحطة ليست ضمن رحلتك.',
        'no-vehicle'       => 'هذه الرحلة بلا مركبة.',
    ],
    'problem' => [
        'at'    => '(في :time)',
        'note'  => 'مشكلة أبلغ عنها السائق (:kind): :description',
        'kinds' => [
            'breakdown' => 'عطل',
            'accident' => 'حادث',
            'damage' => 'ضرر',
            'delay' => 'تأخير',
            'road' => 'مشكلة في الطريق',
            'other' => 'أخرى',
        ],
    ],
];
