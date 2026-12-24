<?php

// Driver phone API (2026-12-23).
return [
    'errors' => [
        'not-your-trip'    => 'Safari hii si yako.',
        'trip-closed'      => 'Safari hii imekamilika au imeghairiwa.',
        'stop-not-on-trip' => 'Kituo hiki hakipo kwenye safari yako.',
        'no-vehicle'       => 'Safari hii haina gari.',
    ],
    'problem' => [
        'at'    => '(iliyoonekana saa :time)',
        'note'  => 'Tatizo limeripotiwa na dereva (:kind): :description',
        'kinds' => [
            'breakdown' => 'Hitilafu',
            'accident' => 'Ajali',
            'damage' => 'Uharibifu',
            'delay' => 'Kuchelewa',
            'road' => 'Tatizo la barabara',
            'other' => 'Nyingine',
        ],
    ],
];
