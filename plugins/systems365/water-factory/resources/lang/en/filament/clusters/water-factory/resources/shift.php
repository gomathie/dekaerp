<?php

return [
    'navigation' => [
        'title' => 'Shift production',
    ],
    'form' => [
        'fields' => [
            'produced-on'       => 'Date',
            'shift-name'        => 'Shift',
            'work-center'       => 'Line',
            'product'           => 'Product',
            'good-bags'         => 'Good bags',
            'rejected-sachets'  => 'Rejected sachets',
            'film-used'         => 'Film used (kg)',
            'film-lot'          => 'Film lot',
            'packing-used'      => 'Packing bags used',
            'labels-used'       => 'Labels used',
            'downtime-minutes'  => 'Downtime (minutes)',
            'downtime-reason'   => 'Downtime reason',
            'notes'             => 'Notes',
            'state'             => 'State',
            'lot'               => 'Lot',
            'order'             => 'Manufacturing order',
        ],
    ],
    'table' => [
        'columns' => [
            'produced-on' => 'Date',
            'shift-name'  => 'Shift',
            'product'     => 'Product',
            'good-bags'   => 'Good bags',
            'lot'         => 'Lot',
            'state'       => 'State',
        ],
    ],
    'infolist' => [
        'sections' => [
            'shift' => 'Shift',
        ],
    ],
    'actions' => [
        'submit' => [
            'label'        => 'Submit',
            'notification' => 'Shift submitted. The lot is on hold for QC.',
        ],
        'reverse' => [
            'label'        => 'Reverse',
            'reason'       => 'Reason',
            'notification' => 'Shift reversed',
        ],
    ],
];
