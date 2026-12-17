<?php

return [
    'navigation' => [
        'title' => 'Batch release',
    ],
    'title' => 'Batch release',
    'yes'   => 'Yes',
    'columns' => [
        'lot'                => 'Lot',
        'product'            => 'Product',
        'state'              => 'State',
        'released-by-maker'  => 'Released by the maker',
    ],
    'fields' => [
        'passed' => 'Passed',
        'reason' => 'Reason',
    ],
    'actions' => [
        'release'    => 'Release',
        'reject'     => 'Reject',
        'hold-again' => 'Hold again',
    ],
    'notifications' => [
        'released' => 'Batch released',
        'rejected' => 'Batch rejected and scrapped',
        'held'     => 'Batch held again',
    ],
];
