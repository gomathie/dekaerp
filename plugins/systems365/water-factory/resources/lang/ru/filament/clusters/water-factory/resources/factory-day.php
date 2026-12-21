<?php

return [
    'model'      => 'День фабрики',
    'navigation' => [
        'title' => 'Дни фабрики',
    ],
    'columns' => [
        'date'          => 'День',
        'opening'       => 'Начало',
        'produced'      => 'Произведено',
        'loaded-gate'   => 'Погружено у ворот',
        'loaded-trucks' => 'Погружено на машины',
        'expected'      => 'Ожидается на складе',
        'counted'       => 'Пересчитано на складе',
        'variance'      => 'Разница',
    ],
    'actions' => [
        'close' => [
            'label'        => 'Закрыть день',
            'figures'      => 'День на сейчас',
            'notification' => 'День закрыт.',
            'difference'   => 'День закрыт. Пересчёт расходится на :variance пакетов; это в списке расхождений.',
        ],
    ],
];
