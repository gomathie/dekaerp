<?php

return [
    'navigation' => [
        'title' => 'Производство по сменам',
    ],
    'form' => [
        'fields' => [
            'produced-on'      => 'Дата',
            'shift-name'       => 'Смена',
            'work-center'      => 'Линия',
            'product'          => 'Товар',
            'good-bags'        => 'Годные мешки',
            'rejected-sachets' => 'Отклонённые пакетики',
            'film-used'        => 'Плёнка (кг)',
            'film-lot'         => 'Партия плёнки',
            'packing-used'     => 'Упаковочные мешки',
            'labels-used'      => 'Этикетки',
            'downtime-minutes' => 'Простой (минуты)',
            'downtime-reason'  => 'Причина простоя',
            'notes'            => 'Заметки',
            'state'            => 'Состояние',
            'lot'              => 'Партия',
            'order'            => 'Производственный заказ',
        ],
    ],
    'table' => [
        'columns' => [
            'produced-on' => 'Дата',
            'shift-name'  => 'Смена',
            'product'     => 'Товар',
            'good-bags'   => 'Годные мешки',
            'lot'         => 'Партия',
            'state'       => 'Состояние',
        ],
    ],
    'infolist' => [
        'sections' => [
            'shift' => 'Смена',
        ],
    ],
    'actions' => [
        'submit' => [
            'label'        => 'Отправить',
            'notification' => 'Смена отправлена. Партия задержана для контроля качества.',
        ],
        'reverse' => [
            'label'        => 'Отменить',
            'reason'       => 'Причина',
            'notification' => 'Смена отменена',
        ],
    ],
];
