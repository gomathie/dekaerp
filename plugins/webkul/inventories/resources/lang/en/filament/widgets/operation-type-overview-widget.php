<?php

return [
    'tabs' => [
        'all'        => 'All',
        'receipts'   => 'Receipts',
        'deliveries' => 'Delivery Orders',
        'internal'   => 'Internal Transfers',
    ],

    'empty' => [
        'no-warehouse' => [
            'heading'     => 'No warehouse yet',
            'description' => 'Receipts, deliveries and transfers start from a warehouse. Create one and they will appear here.',
            'action'      => 'Create warehouse',
        ],

        'none' => [
            'heading'     => 'Nothing to show here',
            'description' => 'No operation types of this kind are set up for this company.',
        ],
    ],
];
