<?php

return [
    'navigation' => [
        'title' => 'Vehicles',
    ],

    'form' => [
        'fields' => [
            'registration-no'              => 'Registration number',
            'name'                         => 'Name',
            'company'                      => 'Company',
            'vehicle-type'                 => 'Vehicle type',
            'ownership'                    => 'Ownership',
            'carrier'                      => 'Carrier',
            'default-driver'               => 'Default driver',
            'equipment'                    => 'Maintenance equipment',
            'telematics-device-ref'        => 'Telematics device reference',
            'telematics-agent-id'          => 'Telematics agent ID',
            'telematics-agent-id-helper'   => 'The telematics platform’s own identifier for this vehicle, which is not the device IMEI. PILOT calls this the agent ID.',
            'capacity-kg'                  => 'Capacity weight',
            'capacity-m3'                  => 'Capacity volume',
            'is-active'                    => 'Active',
            'is-bookable'                  => 'Bookable',
            'is-bookable-helper'           => 'Staff may request this vehicle in Book a vehicle. Vehicles from the GPS platform start unticked.',
        ],
    ],

    'table' => [
        'columns' => [
            'registration-no'       => 'Registration',
            'name'                  => 'Name',
            'ownership'             => 'Ownership',
            'vehicle-type'          => 'Type',
            'carrier'               => 'Carrier',
            'capacity-kg'           => 'Capacity',
            'telematics-device-ref' => 'Telematics',
            'telematics-agent-id'   => 'Telematics agent',
            'company'               => 'Company',
            'is-active'             => 'Active',
            'is-bookable'           => 'Bookable',
        ],

        'filters' => [
            'ownership'    => 'Ownership',
            'vehicle-type' => 'Vehicle type',
        ],
    ],

    'infolist' => [
        'sections' => [
            'general'      => 'Vehicle',
            'capacity'     => 'Capacity',
            'integrations' => 'Integrations',
        ],
    ],

    'actions' => [
        'import-maintenance-equipment' => [
            'label' => 'Import from Maintenance equipment',

            'fields' => [
                'equipment' => 'Equipment',
            ],

            'notification' => [
                'title' => 'Maintenance equipment import finished',
                'body'  => ':created created, :skipped skipped.',
            ],
        ],
    ],

    'downtime' => [
        'section'            => 'Availability',
        'road-status'        => 'Status',
        'on-the-road'        => 'On the road',
        'off-the-road-since' => 'Off the road since :date (:reason)',
        'recent-periods'     => 'Recent periods off the road',
        'no-periods'         => 'Never recorded off the road',
        'starts-at'          => 'From',
        'ends-at'            => 'Until',
        'still-off'          => 'Still off the road',
        'reason'             => 'Reason',
        'notes'              => 'Notes',
        'actions'            => [
            'off-the-road' => [
                'label'        => 'Off the road',
                'heading'      => 'Take this vehicle off the road',
                'description'  => 'Record when and why the vehicle stopped being usable. It counts against availability until it is back in service.',
                'fields'       => [
                    'starts-at' => 'Off the road since',
                    'reason'    => 'Reason',
                    'notes'     => 'Notes',
                ],

                'notification' => 'Vehicle marked off the road',
            ],

            'back-in-service' => [
                'label'        => 'Back in service',
                'heading'      => 'Put this vehicle back in service',
                'fields'       => [
                    'ends-at' => 'Back in service at',
                ],

                'notification' => 'Vehicle back in service',
            ],
        ],
    ],
];
