<?php

return [
    'saved'      => 'Shift saved.',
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
            'packaging-waste'   => 'Spoiled outer bags',
            'from-register'     => 'Filled in from the bagger register.',
            'labels-used'       => 'Labels used',
            'downtime-minutes'  => 'Downtime (minutes)',
            'downtime-reason'   => 'Downtime reason',
            'notes'             => 'Notes',
            'state'             => 'State',
            'started-by'        => 'Started by',
            'started-at'        => 'Started at',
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
        'materials' => [
            'issued'   => 'Bags issued',
            'expected' => 'Bags expected back',
            'check'    => 'Latest bag check',
            'none'     => 'No bag check yet',
            'variance' => 'Difference',
        ],
        'sections' => [
            'materials' => 'Materials and bag check',
            'shift'     => 'Shift',
        ],
    ],
    'actions' => [
        'issue-materials' => [
            'label'        => 'Issue materials',
            'heading'      => 'Hand out materials',
            'description'  => 'Moves film rolls and outer bags from the store to the production floor.',
            'bags'         => 'Outer bags',
            'rolls'        => 'Film rolls',
            'notification' => 'Materials handed out',
        ],
        'return-materials' => [
            'label'          => 'Receive returned bags',
            'heading'        => 'Count the bags that came back',
            'description'    => 'Bags expected back: :expected',
            'bags'           => 'Bags counted back',
            'rolls'          => 'Unused film rolls returned',
            'notification'   => 'Return recorded. Bag difference: :variance',
            'notification-0' => 'Return recorded. The bags add up.',
        ],
        'submit' => [
            'label'              => 'Submit',
            'notification'       => 'Shift submitted. The lot is on hold for QC.',
            'notification-ready' => 'Shift submitted. The bags are ready to sell.',
            'film-beyond-issued' => 'This shift used :kg kg more film than was handed out for it. Check the film used, or record it in the bag check. Submit anyway?',
        ],
        'reverse' => [
            'label'        => 'Reverse',
            'reason'       => 'Reason',
            'notification' => 'Shift reversed',
        ],
    ],
    'register' => [
        'title'  => 'Bagger register',
        'fields' => [
            'bagger'          => 'Bagger',
            'assigned'        => 'Bags given',
            'unused-returned' => 'Unused bags returned',
            'finished'        => 'Finished',
            'exchanged'       => 'Spoiled bags exchanged',
            'exchanged-help'  => 'For information only: the shift\'s waste count is the one used.',
        ],
        'exchanges-warning' => 'The exchanged bags add up to more than the shift\'s waste count. Check one of the two.',
        'actions'           => [
            'add' => 'Add bagger',
        ],
    ],
];
