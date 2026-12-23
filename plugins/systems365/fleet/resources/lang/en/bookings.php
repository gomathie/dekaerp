<?php

return [
    'navigation' => [
        'title' => 'Vehicle bookings',
    ],
    'empty' => [
        'heading'     => 'No vehicle bookings yet',
        'description' => 'Book a vehicle and it appears here.',
    ],
    'table' => [
        'vehicle'       => 'Vehicle',
        'requester'     => 'Asked by',
        'driver'        => 'Driver',
        'driver-needed' => 'Needs a driver',
        'starts-at'     => 'From',
        'ends-at'       => 'Until',
        'purpose'       => 'Purpose',
        'state'         => 'Status',
        'distance'      => 'Distance',
        'damage'        => 'Damage',
    ],
    'notices' => [
        'requested' => [
            'title' => 'Vehicle booking to review',
            'body'  => ':requester asks for :vehicle from :from until :until.',
        ],
        'approved' => [
            'title' => 'Vehicle booking approved',
            'body'  => 'Your booking of :vehicle from :from until :until is approved.',
        ],
        'refused' => [
            'title' => 'Vehicle booking refused',
            'body'  => 'Your booking of :vehicle from :from until :until was refused.',
        ],
        'cancelled' => [
            'title' => 'Vehicle booking cancelled',
            'body'  => 'Your booking of :vehicle from :from until :until was cancelled.',
        ],
        'no-show' => [
            'title' => 'Vehicle booking marked as no-show',
            'body'  => 'Your booking of :vehicle from :from was not picked up and has been released.',
        ],
        'late' => [
            'title' => 'Vehicle not returned on time',
            'body'  => ':vehicle, booked by :requester until :until, has not been returned.',
        ],
        'rescheduled' => [
            'title' => 'Vehicle booking moved',
            'body'  => 'Your booking of :vehicle now runs from :from until :until.',
        ],
        'damaged' => [
            'title' => 'Vehicle damage reported',
            'body'  => ':requester reported damage to :vehicle on return.',
        ],
        'driver-assigned' => [
            'title' => 'Driver assigned to a vehicle booking',
            'body'  => 'You drive :requester in :vehicle from :from until :until.',
        ],
    ],
    'form' => [
        'fields' => [
            'starts-at'           => 'From',
            'ends-at'             => 'Until',
            'purpose'             => 'Purpose',
            'destination'         => 'Destination',
            'reason'              => 'Reason',
            'needs-driver'        => 'I need a driver',
            'needs-driver-helper' => 'Leave off if you will drive. You need a valid driving licence; if the company keeps driver records, yours is checked.',
            'passengers'          => 'Passengers',
            'vehicle'             => 'Vehicle',
            'vehicle-helper'      => 'Only vehicles free for the whole period are listed.',
            'vehicle-none'        => 'Choose the dates first. No vehicle listed means none is free for that period.',
        ],
    ],
    'create' => [
        'title'    => 'Book a vehicle',
        'sent'     => 'Request sent. You will be told when it is decided.',
        'approved' => 'Booking approved.',
    ],
    'tabs' => [
        'mine'   => 'My bookings',
        'review' => 'To review',
        'all'    => 'All bookings',
    ],
    'actions' => [
        'approve' => [
            'label'         => 'Approve',
            'heading'       => 'Approve this booking',
            'note'          => 'Note to the person who asked (optional)',
            'driver'        => 'Driver',
            'driver-helper' => 'Optional. Only drivers free for the whole booking are listed.',
            'done'          => 'Booking approved.',
        ],
        'change-driver' => [
            'label'   => 'Change driver',
            'heading' => 'Change the driver',
            'helper'  => 'Leave empty to remove the driver. Only drivers free for the whole booking are listed.',
            'done'    => 'Driver updated.',
        ],
        'refuse' => [
            'label'   => 'Refuse',
            'heading' => 'Refuse this booking',
            'reason'  => 'Reason (sent to the person who asked)',
            'done'    => 'Booking refused.',
        ],
        'cancel' => [
            'label'   => 'Cancel booking',
            'heading' => 'Cancel this booking',
            'reason'  => 'Reason (sent to the person who asked)',
            'done'    => 'Booking cancelled.',
        ],
        'pick-up' => [
            'label'   => 'Pick up',
            'heading' => 'Pick up the vehicle',
            'done'    => 'Vehicle picked up.',
        ],
        'return' => [
            'label'   => 'Return',
            'heading' => 'Return the vehicle',
            'damage'  => 'Was anything damaged?',
            'note'    => 'Note (required when something is damaged)',
            'done'    => 'Vehicle returned.',
        ],
        'odometer' => 'Odometer',
        'photos'   => 'Photos',
        'fuel'     => 'Fuel level',
    ],
    'vehicle' => [
        'book' => 'Book this vehicle',
        'tab'  => 'Bookings',
    ],
    'maintenance' => [
        'name' => 'Damage reported on return of :vehicle',
    ],
    'mail' => [
        'open' => 'Open vehicle bookings',
    ],
    'calendar' => [
        'title' => 'Calendar',
        'list'  => 'List',
        'moved' => 'Booking moved.',
    ],
];
