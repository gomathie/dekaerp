<?php

return [
    'fields' => [
        'trailer'      => 'Trailer',
        'trailer-help' => 'Optional. Its capacity is added to the vehicle\'s.',
        'loading-dock' => 'Loading dock',
    ],

    'refusals' => [
        'vehicle-is-trailer' => ':vehicle is a trailer. Choose a vehicle that drives, and add the trailer separately.',
        'not-a-trailer'      => 'The chosen trailer is not an active trailer of this company.',
    ],
];
