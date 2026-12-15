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
        'telematics-api-version'            => 'PILOT API version',
        'telematics-api-version-helper'     => 'v2 is what PILOT accounts have used so far. Choose v3 only when PILOT has given you v3 access.',
        'telematics-pilot-link'             => 'PILOT link',
        'telematics-pilot-link-helper'      => 'The address you open to sign in to PILOT, for example https://pilot-gps.africa. Only PILOT’s own servers are accepted.',
        'telematics-account'                => 'Account',
        'telematics-token'                  => 'Access token',
        'telematics-token-helper'           => 'Create a token in Wialon with view and online tracking rights only, ideally for a separate user. Never give a token with full access.',
        'telematics-plate-field'            => 'Plate field',
        'telematics-plate-field-helper'     => 'The name of the Wialon profile field that holds the registration plate. Leave empty for registration_plate.',
        'telematics-allow-http'             => 'Allow plain HTTP',
        'telematics-allow-http-helper'      => 'Warning: without HTTPS your account name and sign-in code travel unencrypted. Switch this on only if the platform does not answer over HTTPS.',
        'telematics-last-run'               => 'Last GPS sync',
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
            'label'        => 'Sync now',
            'heading'      => 'Bring in vehicles and positions from the GPS platform?',
            'description'  => 'Vehicles found on the platform are created or updated in this company’s fleet, and their last positions are stored. A vehicle that came from the platform and is no longer there is made inactive, never deleted. Vehicles entered by hand are not touched.',
            'notification' => ':created created, :updated updated, :skipped skipped, :missing no longer listed (left as they are), :positions positions stored.',
            'error'        => 'GPS sync failed',
        ],
    ],

    'notifications' => [
        'saved'              => 'Settings saved',
        'connection-failed'  => 'Not saved: the GPS connection did not pass its test',
        'connection-refused' => 'The platform refused the sign-in. Check the account and password.',
    ],

    'last-run' => [
        'never'   => 'Not synced yet',
        'running' => 'Running since :time',
        'done'    => 'Done :time',
        'failed'  => 'Failed :time: :message',
    ],
];
