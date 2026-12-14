<?php

return [
    'navigation' => [
        'title' => 'Settings',
    ],

    'title'      => 'Fleet settings',
    'subheading' => 'Settings for :company. Fleet is switched on and off per company.',
    'no-company' => 'Select a company first: Fleet settings are kept per company.',

    'sections' => [
        'bookings'                 => 'Bookings',
        'status'                   => 'Status',
        'integrations'             => 'GPS tracking',
        'integrations-description' => 'Connect your GPS tracking platform to bring in your vehicles and their last position.',
    ],

    'status' => [
        'enabled'  => 'Fleet is on for this company',
        'disabled' => 'Fleet is off for this company',
    ],

    'fields' => [
        'booking-auto-approve-hours'        => 'Approve at once up to (hours)',
        'booking-auto-approve-hours-helper' => 'Leave empty to send every booking to an approver. A booking of a named vehicle this long or shorter is approved at once.',
        'booking-max-hours'                 => 'Longest booking (hours)',
        'booking-max-hours-helper'          => 'Leave empty for no limit.',
        'booking-no-show-minutes'           => 'No-show after (minutes)',
        'booking-no-show-minutes-helper'    => 'A booking not picked up this long after its start is released.',
        'booking-sms'                       => 'Text messages for bookings',
        'booking-sms-helper'                => 'Sent only through the company\'s own SMS provider (company page › Email and SMS), to the mobile number on the employee record.',
        'telematics-provider'               => 'GPS platform',
        'telematics-provider-helper'        => 'The GPS tracking platform this company uses. Leave empty if it does not use one.',
        'telematics-server'                 => 'Server URL',
        'telematics-server-helper'          => 'The address of your GPS platform.',
        'telematics-node'                   => 'Node',
        'telematics-node-helper'            => 'PILOT only. Leave at 1 unless your account uses another node.',
        'telematics-username'               => 'Username',
        'telematics-password'               => 'Password',
    ],

    'actions' => [
        'save' => 'Save',

        'enable' => [
            'label'        => 'Switch Fleet on',
            'heading'      => 'Switch Fleet on for this company?',
            'description'  => 'Vehicles and drivers become available to users of this company who have Fleet permissions.',
            'notification' => 'Fleet switched on',
        ],

        'disable' => [
            'label'        => 'Switch Fleet off',
            'heading'      => 'Switch Fleet off for this company?',
            'description'  => 'Fleet is hidden and no new vehicles or drivers can be added. Existing data is kept, and switching it on again restores access.',
            'notification' => 'Fleet switched off',
        ],

        'telematics-sync' => [
            'label'        => 'Sync PILOT vehicles',
            'heading'      => 'Bring in vehicles from PILOT?',
            'description'  => 'Vehicles found in PILOT are created or updated in this company\'s fleet. Vehicles that are not in PILOT are not touched.',
            'notification' => ':created created, :updated updated, :skipped skipped.',
            'error'        => 'PILOT sync failed',
        ],
    ],

    'notifications' => [
        'saved' => 'Settings saved',
    ],
];
