<?php

return [
    'model'      => 'Деньги у ворот',
    'navigation' => [
        'title' => 'Деньги у ворот',
    ],
    'columns' => [
        'collected-at' => 'Получено',
        'held-by'      => 'У кого',
        'customer'     => 'Клиент',
        'vehicle'      => 'Машина',
        'method'       => 'Способ',
        'reference'    => 'Номер',
        'amount'       => 'Сумма',
        'state'        => 'Состояние',
    ],
    'filters' => [
        'held' => 'Ещё не сданы',
    ],
    'states' => [
        'held'        => 'На руках',
        'handed_over' => 'Сданы',
    ],
    'methods' => [
        'cash' => 'Наличные',
        'momo' => 'Mobile Money',
    ],
    'reported-by-phone' => 'сообщено по телефону',
    'actions'           => [
        'record' => [
            'label'          => 'Записать деньги',
            'load'           => 'За какую погрузку',
            'held-by'        => 'Деньги у',
            'held-by-help'   => 'Для охранника, который позвонил. Оставьте пустым, если деньги у вас.',
            'held-by-name'   => 'Или его имя, если у него нет учётной записи',
            'notification'   => 'Деньги записаны.',
        ],
        'handover' => [
            'label'        => 'Сдача денег',
            'collections'  => 'Пересчитанные деньги',
            'counted'      => 'Пересчитано',
            'notification' => 'Деньги сданы.',
            'short'        => 'Деньги сданы. Не хватило денег; это в списке расхождений.',
        ],
    ],
];
