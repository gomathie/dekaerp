<?php

return [
    'navigation' => [
        'title'  => 'Stock counts',
        'single' => 'Stock count',
    ],
    'form' => [
        'location'      => 'Warehouse or location',
        'location-help' => 'Everything stored here and in the places under it is listed.',
        'counter'       => 'Counter',
        'scheduled-at'  => 'Count date',
        'note'          => 'Note',
    ],
    'infolist' => [
        'name'         => 'Count',
        'state'        => 'Status',
        'kind'         => 'Type',
        'kinds'        => [
            'manual' => 'Manual',
            'cycle'  => 'Cycle count',
        ],
        'location'     => 'Warehouse or location',
        'counter'      => 'Counter',
        'scheduled-at' => 'Count date',
        'applied-by'   => 'Applied by',
        'applied-at'   => 'Applied on',
        'note'         => 'Note',
    ],
    'table' => [
        'name'         => 'Count',
        'location'     => 'Warehouse or location',
        'counter'      => 'Counter',
        'scheduled-at' => 'Count date',
        'lines'        => 'Lines',
        'state'        => 'Status',
    ],
    'actions' => [
        'cycle-counts' => [
            'label'       => 'Create cycle counts',
            'description' => 'Lists the products due for counting by their A, B or C class, one count per warehouse. This also runs every morning.',
            'done'        => '{0} Nothing is due for counting.|{1} :count cycle count created.|[2,*] :count cycle counts created.',
        ],
        'frequencies' => [
            'label'       => 'Count frequency',
            'description' => 'How often each class is counted. Classes are worked out monthly from the last 12 months of sales: A makes 80% of value, B the next 15%, C the rest.',
            'a'           => 'Class A every',
            'b'           => 'Class B every',
            'c'           => 'Class C every',
            'days'        => 'days',
            'saved'       => 'Count frequency saved.',
        ],
        'start' => [
            'label' => 'Start counting',
            'done'  => 'Counting started.',
        ],
        'print' => [
            'label' => 'Print count sheet',
        ],
        'submit' => [
            'label'       => 'Submit',
            'description' => 'Counting closes and the count waits for someone allowed to apply it. Lines left blank are not changed.',
            'done'        => 'Count submitted.',
        ],
        'apply' => [
            'label'       => 'Apply to stock',
            'description' => 'Each counted line becomes the stock on hand, recorded as an adjustment. Goods moved since the count started are taken into account.',
            'done'        => 'Stock updated from the count.',
        ],
        'cancel' => [
            'label' => 'Cancel count',
            'done'  => 'Count cancelled.',
        ],
    ],
    'lines' => [
        'title'          => 'Lines',
        'location'       => 'Location',
        'product'        => 'Product',
        'lot'            => 'Lot',
        'expected'       => 'Expected',
        'counted'        => 'Counted',
        'difference'     => 'Difference',
        'applied'        => 'Applied',
        'counted-filter' => 'Counted',
        'add'            => [
            'label' => 'Add a line',
        ],
    ],
    'sheet' => [
        'title'      => 'Count sheet',
        'location'   => 'Warehouse or location',
        'counter'    => 'Counter',
        'date'       => 'Date',
        'place'      => 'Location',
        'product'    => 'Product',
        'lot'        => 'Lot',
        'unit'       => 'Unit',
        'counted'    => 'Counted',
        'empty'      => 'Nothing in stock here.',
        'counted-by' => 'Counted by (name and signature)',
        'checked-by' => 'Checked by (name and signature)',
    ],
];
