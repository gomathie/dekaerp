<?php

return [
    'navigation' => [
        'title' => 'Veículos',
    ],

    'form' => [
        'fields' => [
            'registration-no'            => 'Número de registro',
            'name'                       => 'Nome',
            'company'                    => 'Empresa',
            'vehicle-type'               => 'Tipo de veículo',
            'ownership'                  => 'Propriedade',
            'carrier'                    => 'Transportadora',
            'default-driver'             => 'Motorista padrão',
            'equipment'                  => 'Equipamento de manutenção',
            'telematics-device-ref'      => 'Referência do dispositivo telemático',
            'telematics-agent-id'        => 'ID do agente telemático',
            'telematics-agent-id-helper' => 'O identificador próprio deste veículo na plataforma de telemetria, que não é o IMEI do dispositivo. A PILOT chama isso de ID do agente.',
            'capacity-kg'                => 'Capacidade de peso',
            'capacity-m3'                => 'Capacidade de volume',
            'is-active'                  => 'Ativo',
            'is-bookable'                => 'Reservável',
            'is-bookable-helper'         => 'A equipe pode solicitar este veículo em Reservar um veículo. Os veículos da plataforma GPS começam desmarcados.',
        ],
    ],

    'table' => [
        'columns' => [
            'registration-no'       => 'Registro',
            'name'                  => 'Nome',
            'ownership'             => 'Propriedade',
            'vehicle-type'          => 'Tipo',
            'carrier'               => 'Transportadora',
            'capacity-kg'           => 'Capacidade',
            'telematics-device-ref' => 'Telemática',
            'telematics-agent-id'   => 'Agente telemático',
            'company'               => 'Empresa',
            'is-active'             => 'Ativo',
            'is-bookable'           => 'Reservável',
        ],

        'filters' => [
            'ownership'    => 'Propriedade',
            'vehicle-type' => 'Tipo de veículo',
        ],
    ],

    'infolist' => [
        'sections' => [
            'general'      => 'Veículo',
            'capacity'     => 'Capacidade',
            'integrations' => 'Integrações',
        ],
    ],

    'actions' => [
        'import-maintenance-equipment' => [
            'label' => 'Importar dos equipamentos de Manutenção',

            'fields' => [
                'equipment' => 'Equipamento',
            ],

            'notification' => [
                'title' => 'Importação de equipamentos de manutenção concluída',
                'body'  => ':created criados, :skipped ignorados.',
            ],
        ],
    ],

    'downtime' => [
        'section'            => 'Disponibilidade',
        'road-status'        => 'Situação',
        'on-the-road'        => 'Em serviço',
        'off-the-road-since' => 'Parado desde :date (:reason)',
        'recent-periods'     => 'Períodos parados recentes',
        'no-periods'         => 'Nunca registrado como parado',
        'starts-at'          => 'De',
        'ends-at'            => 'Até',
        'still-off'          => 'Ainda parado',
        'reason'             => 'Motivo',
        'notes'              => 'Observações',
        'actions'            => [
            'off-the-road' => [
                'label'        => 'Parado',
                'heading'      => 'Tirar este veículo de serviço',
                'description'  => 'Registre quando e por que o veículo deixou de poder ser usado. Ele conta contra a disponibilidade até voltar ao serviço.',
                'fields'       => [
                    'starts-at' => 'Parado desde',
                    'reason'    => 'Motivo',
                    'notes'     => 'Observações',
                ],

                'notification' => 'Veículo marcado como parado',
            ],

            'back-in-service' => [
                'label'        => 'De volta ao serviço',
                'heading'      => 'Colocar este veículo de volta em serviço',
                'fields'       => [
                    'ends-at' => 'De volta ao serviço em',
                ],

                'notification' => 'Veículo de volta ao serviço',
            ],
        ],
    ],
];
