<?php

return [
    'title' => 'Pilot checklist',
    'steps' => [
        'perpetual'   => 'The company is on perpetual inventory before the first shift.',
        'logistics'   => 'Logistics and Fleet company settings are on, not only the module grant.',
        'workspace'   => 'The water factory workspace is switched on for this company only.',
        'shift'       => 'A shift submits one held lot. The same form key does not create a second lot.',
        'release'     => 'QC releases the lot. A held lot cannot be loaded.',
        'load'        => 'Released lots are loaded onto the trip.',
        'deliver'     => 'The proof-of-delivery link records delivered, short, damaged and returned quantities.',
        'close'       => 'Closeout records collections. Pending Mobile Money stays draft until a cashier verifies it.',
        'shortage'    => 'A cash shortage is owed by the driver. The customer invoice is unchanged.',
        'trace'       => 'The lot trace shows the film and packing lots and the customers who received the bags.',
    ],
];
