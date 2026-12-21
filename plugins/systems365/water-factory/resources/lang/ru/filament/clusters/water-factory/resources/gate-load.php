<?php

return [
    'model'      => 'Погрузка у ворот',
    'navigation' => [
        'title' => 'Погрузки у ворот',
    ],
    'columns' => [
        'loaded-at'   => 'Погружено',
        'customer'    => 'Клиент',
        'driver'      => 'Водитель',
        'vehicle'     => 'Машина',
        'quantity'    => 'Погружено пакетов',
        'invoice'     => 'Счёт',
        'payment'     => 'Оплата',
        'below-stock' => 'Ниже остатка',
    ],
    'filters' => [
        'waiting' => 'Ждёт счёта',
    ],
    'invoice-states' => [
        'waiting' => 'Ждёт счёта',
        'linked'  => 'Счёт выставлен',
    ],
    'payment-states' => [
        'unpaid'        => 'Не оплачено',
        'paid'          => 'Оплачено',
        'on_credit'     => 'В кредит',
        'with_security' => 'У охраны',
    ],
    'actions' => [
        'load-without-invoice' => [
            'label' => 'Погрузить без счёта',
            'notes' => 'Заметки',
        ],
        'invoice' => [
            'label'        => 'Выставить счёт',
            'notification' => 'Счёт выставлен.',
        ],
    ],
    'reminder' => [
        'title' => 'Погрузка ждёт счёта',
        'body'  => ':quantity пакетов погружено для :driver (:vehicle) без счёта. Откройте «Погрузки у ворот», чтобы выставить его.',
    ],
];
