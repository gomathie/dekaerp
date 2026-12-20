<?php

return [
    'navigation' => [
        'title' => 'Закрытие',
    ],
    'title' => 'Закрыть рейс',
    'fields' => [
        'trip'      => 'Рейс',
        'invoice'   => 'Счёт',
        'method'    => 'Способ',
        'amount'    => 'Сумма',
        'reference' => 'Ссылка Mobile Money',
        'counted'   => 'Пересчитанная касса',
        'key'       => 'Ключ отправки',
    ],
    'methods' => [
        'cash'   => 'Наличные',
        'momo'   => 'Mobile Money',
        'credit' => 'Кредит',
    ],
    'actions' => [
        'close' => 'Закрыть рейс',
    ],
    'notifications' => [
        'closed' => 'Рейс закрыт.',
    ],
];
