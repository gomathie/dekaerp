<?php

return [
    'navigation' => [
        'settings' => [
            'label' => 'Настройки',
            'group' => 'Продажи',
        ],
    ],

    'documents' => [
        'title'                 => ':document № :name',
        'date'                  => 'Дата :document',
        'expiration-date'       => 'Срок действия',
        'product'               => 'Товар',
        'quantity'              => 'Количество',
        'unit'                  => 'Ед. изм.',
        'unit-price'            => 'Цена за ед.',
        'options'               => 'Опции',
        'subtotal'              => 'Подытог',
        'tax'                   => 'Налог',
        'discount'              => 'Скидка',
        'grand-total'           => 'Итого к оплате',
        'payment-information'   => 'Платёжная информация',
        'payment-communication' => 'Назначение платежа',
        'account-details'       => 'по следующим реквизитам:',
    ],

    'return-credit-note' => [
        'title'  => 'Возвращённые товары уже были выставлены в счёте',
        'body'   => 'Счёт :invoice включает товары из этого возврата. Создать кредит-ноту?',
        'action' => 'Открыть счёт для кредит-ноты',
    ],
];
