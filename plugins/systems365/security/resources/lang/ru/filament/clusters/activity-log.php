<?php

return [
    'title'           => 'Журнал действий',
    'navigation'      => 'Журнал действий',
    'group'           => 'Общее',
    'system'          => 'Система',
    'by-support'      => ':name (поддержка DEKA: :support)',
    'export'          => 'Экспорт',
    'export-complete' => 'Экспорт журнала действий готов, строк: :count.',

    'columns' => [
        'when'    => 'Когда',
        'who'     => 'Кто',
        'record'  => 'Запись',
        'action'  => 'Действие',
        'changes' => 'Изменения',
    ],

    'filters' => [
        'record-type' => 'Тип записи',
        'from'        => 'С',
        'until'       => 'По',
    ],

    'events' => [
        'created'                        => 'Создано',
        'updated'                        => 'Изменено',
        'deleted'                        => 'Удалено',
        'soft_deleted'                   => 'Архивировано',
        'hard_deleted'                   => 'Удалено',
        'restored'                       => 'Восстановлено',
        'reset'                          => 'Возвращено в черновик',
        'cancelled'                      => 'Отменено',
        'security-impersonation_started' => 'Вход поддержки начат',
        'security-impersonation_ended'   => 'Вход поддержки завершён',
        'impersonation'                  => 'Входы поддержки',
    ],

    'impersonation-endings' => [
        'ended'   => 'Завершён администратором',
        'expired' => 'Время истекло (60 минут)',
        'invalid' => 'Завершён: доступ больше не разрешён',
        'logout'  => 'Завершён при выходе',
    ],
];
