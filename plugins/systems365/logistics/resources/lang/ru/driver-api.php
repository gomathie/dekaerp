<?php

// Driver phone API (2026-12-23).
return [
    'errors' => [
        'not-your-trip'    => 'Это не ваш рейс.',
        'trip-closed'      => 'Этот рейс завершён или отменён.',
        'stop-not-on-trip' => 'Этой точки нет в вашем рейсе.',
        'no-vehicle'       => 'У этого рейса нет машины.',
    ],
    'problem' => [
        'at'    => '(замечено в :time)',
        'note'  => 'Проблема от водителя (:kind): :description',
        'kinds' => [
            'breakdown' => 'Поломка',
            'accident' => 'Авария',
            'damage' => 'Повреждение',
            'delay' => 'Задержка',
            'road' => 'Проблема на дороге',
            'other' => 'Другое',
        ],
    ],
];
