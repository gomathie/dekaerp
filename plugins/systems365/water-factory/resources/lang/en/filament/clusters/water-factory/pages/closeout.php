<?php

return [
    'navigation' => [
        'title' => 'Closeout',
    ],
    'title' => 'Close a trip',
    'fields' => [
        'trip'      => 'Trip',
        'invoice'   => 'Invoice',
        'method'    => 'Method',
        'amount'    => 'Amount',
        'reference' => 'Mobile Money reference',
        'counted'   => 'Counted cash',
        'key'       => 'Submission key',
    ],
    'methods' => [
        'cash'   => 'Cash',
        'momo'   => 'Mobile Money',
        'credit' => 'Credit',
    ],
    'actions' => [
        'close' => 'Close trip',
    ],
    'notifications' => [
        'closed' => 'The trip has been closed.',
    ],
];
