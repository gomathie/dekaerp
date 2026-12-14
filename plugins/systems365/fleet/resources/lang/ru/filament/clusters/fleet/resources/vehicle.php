<?php

return [
    'navigation' => [
        'title' => 'Транспортные средства',
    ],

    'form' => [
        'fields' => [
            'registration-no'              => 'Регистрационный номер',
            'name'                         => 'Название',
            'company'                      => 'Компания',
            'vehicle-type'                 => 'Тип транспорта',
            'ownership'                    => 'Владение',
            'carrier'                      => 'Перевозчик',
            'default-driver'               => 'Водитель по умолчанию',
            'equipment'                    => 'Оборудование обслуживания',
            'telematics-device-ref'        => 'Ссылка на телематическое устройство',
            'telematics-agent-id'          => 'ID агента телематики',
            'telematics-agent-id-helper'   => 'Собственный идентификатор этого транспортного средства на платформе телематики — это не IMEI устройства. В PILOT он называется ID агента.',
            'capacity-kg'                  => 'Грузоподъёмность',
            'capacity-m3'                  => 'Вместимость по объёму',
            'is-active'                    => 'Активен',
            'is-bookable'                  => 'Можно бронировать',
            'is-bookable-helper'           => 'Сотрудники могут запросить этот автомобиль в разделе «Забронировать автомобиль». Автомобили из GPS-платформы сначала не отмечены.',
        ],
    ],

    'table' => [
        'columns' => [
            'registration-no'       => 'Госномер',
            'name'                  => 'Название',
            'ownership'             => 'Владение',
            'vehicle-type'          => 'Тип',
            'carrier'               => 'Перевозчик',
            'capacity-kg'           => 'Вместимость',
            'telematics-device-ref' => 'Телематика',
            'telematics-agent-id'   => 'Агент телематики',
            'company'               => 'Компания',
            'is-active'             => 'Активен',
            'is-bookable'           => 'Можно бронировать',
        ],

        'filters' => [
            'ownership'    => 'Владение',
            'vehicle-type' => 'Тип транспорта',
        ],
    ],

    'infolist' => [
        'sections' => [
            'general'      => 'Транспортное средство',
            'capacity'     => 'Вместимость',
            'integrations' => 'Интеграции',
        ],
    ],

    'actions' => [
        'import-maintenance-equipment' => [
            'label' => 'Импорт из оборудования обслуживания',

            'fields' => [
                'equipment' => 'Оборудование',
            ],

            'notification' => [
                'title' => 'Импорт оборудования обслуживания завершён',
                'body'  => 'Создано: :created, пропущено: :skipped.',
            ],
        ],
    ],

    'downtime' => [
        'section'            => 'Готовность',
        'road-status'        => 'Статус',
        'on-the-road'        => 'В работе',
        'off-the-road-since' => 'Простаивает с :date (:reason)',
        'recent-periods'     => 'Последние простои',
        'no-periods'         => 'Простоев не зарегистрировано',
        'starts-at'          => 'С',
        'ends-at'            => 'По',
        'still-off'          => 'Всё ещё простаивает',
        'reason'             => 'Причина',
        'notes'              => 'Примечания',
        'actions'            => [
            'off-the-road' => [
                'label'        => 'Вывести из работы',
                'heading'      => 'Вывести это транспортное средство из работы',
                'description'  => 'Укажите, когда и почему транспортное средство стало непригодным. Простой снижает готовность, пока оно не вернётся в работу.',
                'fields'       => [
                    'starts-at' => 'Простаивает с',
                    'reason'    => 'Причина',
                    'notes'     => 'Примечания',
                ],

                'notification' => 'Транспортное средство выведено из работы',
            ],

            'back-in-service' => [
                'label'        => 'Вернуть в работу',
                'heading'      => 'Вернуть это транспортное средство в работу',
                'fields'       => [
                    'ends-at' => 'Возвращено в работу',
                ],

                'notification' => 'Транспортное средство снова в работе',
            ],
        ],
    ],
];
