<?php

return [
    'model'      => 'Gate money',
    'navigation' => [
        'title' => 'Gate money',
    ],
    'columns' => [
        'collected-at' => 'Taken',
        'held-by'      => 'Held by',
        'customer'     => 'Customer',
        'vehicle'      => 'Vehicle',
        'method'       => 'Paid by',
        'reference'    => 'Reference',
        'amount'       => 'Amount',
        'state'        => 'State',
    ],
    'filters' => [
        'held' => 'Not yet handed over',
    ],
    'states' => [
        'held'        => 'Held',
        'handed_over' => 'Handed over',
    ],
    'methods' => [
        'cash' => 'Cash',
        'momo' => 'Mobile Money',
    ],
    'reported-by-phone' => 'reported by phone',
    'actions'           => [
        'record' => [
            'label'          => 'Record money',
            'load'           => 'For which load',
            'held-by'        => 'Money held by',
            'held-by-help'   => 'For a guard who phoned it in. Leave empty if it is your own.',
            'held-by-name'   => 'Or his name, if he has no account',
            'notification'   => 'Money recorded.',
        ],
        'handover' => [
            'label'        => 'Handover',
            'collections'  => 'Money counted in',
            'counted'      => 'Amount counted',
            'notification' => 'Handover done.',
            'short'        => 'Handover done. The count was short; it is on the differences list.',
        ],
    ],
];
