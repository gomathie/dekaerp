<?php

return [
    'navigation' => [
        'title' => 'Vehículos',
    ],

    'form' => [
        'fields' => [
            'registration-no'            => 'Número de matrícula',
            'name'                       => 'Nombre',
            'company'                    => 'Empresa',
            'vehicle-type'               => 'Tipo de vehículo',
            'ownership'                  => 'Propiedad',
            'carrier'                    => 'Transportista',
            'default-driver'             => 'Conductor predeterminado',
            'equipment'                  => 'Equipo de mantenimiento',
            'telematics-device-ref'      => 'Referencia del dispositivo telemático',
            'telematics-agent-id'        => 'ID de agente telemático',
            'telematics-agent-id-helper' => 'El identificador propio de este vehículo en la plataforma de telemática, que no es el IMEI del dispositivo. PILOT lo llama ID de agente.',
            'capacity-kg'                => 'Capacidad de peso',
            'capacity-m3'                => 'Capacidad de volumen',
            'is-active'                  => 'Activo',
            'is-bookable'                => 'Reservable',
            'is-bookable-helper'         => 'El personal puede solicitar este vehículo en Reservar un vehículo. Los vehículos de la plataforma GPS empiezan sin marcar.',
        ],
    ],

    'table' => [
        'columns' => [
            'registration-no'       => 'Matrícula',
            'name'                  => 'Nombre',
            'ownership'             => 'Propiedad',
            'vehicle-type'          => 'Tipo',
            'carrier'               => 'Transportista',
            'capacity-kg'           => 'Capacidad',
            'telematics-device-ref' => 'Telemática',
            'telematics-agent-id'   => 'Agente telemático',
            'company'               => 'Empresa',
            'is-active'             => 'Activo',
            'is-bookable'           => 'Reservable',
        ],

        'filters' => [
            'ownership'    => 'Propiedad',
            'vehicle-type' => 'Tipo de vehículo',
        ],
    ],

    'infolist' => [
        'sections' => [
            'general'      => 'Vehículo',
            'capacity'     => 'Capacidad',
            'integrations' => 'Integraciones',
        ],
    ],

    'actions' => [
        'import-maintenance-equipment' => [
            'label' => 'Importar desde equipos de Mantenimiento',

            'fields' => [
                'equipment' => 'Equipo',
            ],

            'notification' => [
                'title' => 'Importación de equipos de mantenimiento finalizada',
                'body'  => ':created creados, :skipped omitidos.',
            ],
        ],
    ],

    'downtime' => [
        'section'            => 'Disponibilidad',
        'road-status'        => 'Estado',
        'on-the-road'        => 'En servicio',
        'off-the-road-since' => 'Fuera de servicio desde :date (:reason)',
        'recent-periods'     => 'Periodos recientes fuera de servicio',
        'no-periods'         => 'Nunca registrado fuera de servicio',
        'starts-at'          => 'Desde',
        'ends-at'            => 'Hasta',
        'still-off'          => 'Sigue fuera de servicio',
        'reason'             => 'Motivo',
        'notes'              => 'Notas',
        'actions'            => [
            'off-the-road' => [
                'label'        => 'Fuera de servicio',
                'heading'      => 'Poner este vehículo fuera de servicio',
                'description'  => 'Registre cuándo y por qué el vehículo dejó de poder usarse. Cuenta contra la disponibilidad hasta que vuelva al servicio.',
                'fields'       => [
                    'starts-at' => 'Fuera de servicio desde',
                    'reason'    => 'Motivo',
                    'notes'     => 'Notas',
                ],

                'notification' => 'Vehículo marcado fuera de servicio',
            ],

            'back-in-service' => [
                'label'        => 'De vuelta en servicio',
                'heading'      => 'Volver a poner este vehículo en servicio',
                'fields'       => [
                    'ends-at' => 'De vuelta en servicio el',
                ],

                'notification' => 'Vehículo de vuelta en servicio',
            ],
        ],
    ],
];
