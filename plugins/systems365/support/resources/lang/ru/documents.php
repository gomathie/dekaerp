<?php

return [
    'titles' => [
        'invoice'               => 'Счёт',
        'bill'                  => 'Счёт поставщика',
        'credit-note'           => 'Кредит-нота',
        'refund'                => 'Возврат',
        'quotation'             => 'Коммерческое предложение',
        'sales-order'           => 'Заказ на продажу',
        'purchase-order'        => 'Заказ на закупку',
        'request-for-quotation' => 'Запрос коммерческого предложения',
        'purchase-agreement'    => 'Соглашение о закупке',
    ],

    'statuses' => [
        'draft'       => 'Черновик',
        'cancelled'   => 'Отменён',
        'paid'        => 'Оплачен',
        'partly-paid' => 'Частично оплачен',
    ],

    'columns' => [
        'item'     => 'Позиция и описание',
        'quantity' => 'Кол-во',
        'rate'     => 'Цена',
        'discount' => 'Скидка',
        'amount'   => 'Сумма',
        'taxes'    => 'Налоги',
    ],

    'bill-to'           => 'Плательщик',
    'vendor'            => 'Поставщик',
    'date'              => 'Дата',
    'due-date'          => 'Срок оплаты',
    'payment-terms'     => 'Условия',
    'reference'         => 'Ссылка',
    'valid-until'       => 'Действует до',
    'salesperson'       => 'Менеджер по продажам',
    'tax-id'            => 'Налоговый номер',
    'subtotal'          => 'Подытог',
    'tax'               => 'Налог',
    'total'             => 'Итого',
    'amount-paid'       => 'Оплачено',
    'balance-due'       => 'К оплате',
    'draft'             => 'Черновик',
    'no-lines'          => 'Нет строк.',
    'payment-details'   => 'Платёжные реквизиты',
    'payment-reference' => 'Назначение платежа: :reference',
    'notes'             => 'Примечания',
    'terms'             => 'Условия и положения',
    'page'              => 'Страница',

    'sample' => [
        'customer' => 'Пример клиента',
        'line'     => 'Вода в бутылках (коробка из 12)',
        'service'  => 'Доставка',
    ],
];
