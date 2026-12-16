<?php

return [
    'errors' => [
        'document-subject'       => 'Row :row: give either a vehicle registration or a driver licence number, not both.',
        'unknown-vehicle'        => 'Row :row: no vehicle with registration :registration was found in this company.',
        'unknown-driver'         => 'Row :row: no driver with licence number :licence was found in this company.',
        'ambiguous-driver'       => 'Row :row: more than one driver has licence number :licence. Correct the drivers first.',
        'duplicate-document'     => 'Row :row: this document is already recorded.',
        'document-refused'       => 'Row :row: :reason',
        'duplicate-licence'      => 'Row :row: a driver with licence number :licence already exists in this company.',
        'duplicate-registration' => 'Row :row: a vehicle with registration :registration already exists in this company.',
        'unknown-vehicle-type'   => 'Row :row: no vehicle type named ":type" was found.',
    ],
];
