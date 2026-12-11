<?php

return [
    'menu'                 => 'Reminders',
    'stop'                 => 'Stop reminders',
    'resume'               => 'Resume reminders',
    'stopped'              => 'Automatic reminders are stopped for this invoice.',
    'resumed'              => 'Automatic reminders are back on for this invoice.',
    'expected'             => 'Expected payment date',
    'expected-description' => 'When the customer said they will pay. It shows on the invoice; leave the date empty to remove it.',
    'saved'                => 'Expected payment date saved.',
    'refused'              => 'You cannot change reminders on this invoice.',
    'note-too-long'        => 'The note can be at most :max characters.',
    'date-before-invoice'  => 'The expected payment date cannot be before the invoice date.',
    'expected-on'          => 'Customer expects to pay on :date.',
    'stopped-badge'        => 'Reminders stopped',

    'fields' => [
        'date' => 'Date',
        'note' => 'Note',
    ],

    'history' => [
        'stopped'          => 'Automatic reminders stopped by :name.',
        'resumed'          => 'Automatic reminders resumed by :name.',
        'expected-set'     => 'Expected payment date set to :date by :name.',
        'expected-cleared' => 'Expected payment date removed by :name.',
    ],
];
