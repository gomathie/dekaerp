<?php

return [
    'model'      => 'Расхождение',
    'navigation' => [
        'title' => 'Расхождения',
    ],
    'columns' => [
        'kind'       => 'Что',
        'quantity'   => 'Количество',
        'amount'     => 'Сумма',
        'state'      => 'Статус',
        'opened'     => 'Обнаружено',
        'decided-by' => 'Решил',
        'reason'     => 'Причина',
        'charged'    => 'Отнесено на',
    ],
    'actions' => [
        'decide' => [
            'label'        => 'Решить',
            'decision'     => 'Решение',
            'write-off'    => 'Списать',
            'charge'       => 'Отнести на сотрудника',
            'person'       => 'Сотрудник',
            'notification' => 'Решение записано.',
        ],
        'undo' => [
            'label'        => 'Отменить решение',
            'reason'       => 'Почему решение неверно?',
            'notification' => 'Решение отменено. Расхождение снова открыто.',
        ],
        'change' => [
            'label'        => 'Изменить решение',
            'notification' => 'Решение изменено.',
        ],
    ],
];
