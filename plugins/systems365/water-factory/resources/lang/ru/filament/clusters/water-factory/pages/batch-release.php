<?php

return [
    'navigation' => [
        'title' => 'Выпуск партий',
    ],
    'title' => 'Выпуск партий',
    'yes'   => 'Да',
    'columns' => [
        'lot'               => 'Партия',
        'product'           => 'Товар',
        'state'             => 'Состояние',
        'released-by-maker' => 'Выпущено изготовителем',
    ],
    'fields' => [
        'passed' => 'Пройдено',
        'reason' => 'Причина',
    ],
    'actions' => [
        'release'    => 'Выпустить',
        'reject'     => 'Отклонить',
        'hold-again' => 'Снова задержать',
    ],
    'notifications' => [
        'released' => 'Партия выпущена',
        'rejected' => 'Партия отклонена и списана в брак',
        'held'     => 'Партия снова задержана',
    ],
];
