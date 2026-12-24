<?php

// Driver phone API (2026-12-23).
return [
    'errors' => [
        'not-your-trip'    => 'This trip is not yours.',
        'trip-closed'      => 'This trip is finished or cancelled.',
        'stop-not-on-trip' => 'This stop is not on your trip.',
        'no-vehicle'       => 'This trip has no vehicle.',
    ],
    'problem' => [
        'at'    => '(seen at :time)',
        'note'  => 'Problem reported by the driver (:kind): :description',
        'kinds' => [
            'breakdown' => 'Breakdown',
            'accident' => 'Accident',
            'damage' => 'Damage',
            'delay' => 'Delay',
            'road' => 'Road problem',
            'other' => 'Other',
        ],
    ],
];
