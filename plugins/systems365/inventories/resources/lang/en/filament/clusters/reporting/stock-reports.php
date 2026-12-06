<?php

return [
    'common' => [
        'product'         => 'Product',
        'category'        => 'Category',
        'warehouse'       => 'Warehouse',
        'on-hand'         => 'On hand',
        'value'           => 'Value at cost',
        'unit-cost'       => 'Unit cost',
        'total'           => 'Total',
        'export'          => 'Export',
        'export-complete' => 'Your export of :count rows is ready.',
    ],

    'by-warehouse' => [
        'title'      => 'Stock by warehouse',
        'subheading' => 'What each warehouse holds now, what is reserved for orders, and what is free to use.',

        'columns' => [
            'reserved'  => 'Reserved',
            'available' => 'Available',
        ],
    ],

    'ageing' => [
        'title'      => 'Stock ageing',
        'subheading' => 'How long the stock on hand has been here, from when it arrived.',

        'columns' => [
            'age-0-30'    => '0–30 days',
            'age-31-60'   => '31–60 days',
            'age-61-90'   => '61–90 days',
            'age-over-90' => 'Over 90 days',
            'oldest'      => 'Oldest since',
        ],
    ],

    'slow-movers' => [
        'title'        => 'Slow movers',
        'subheading'   => 'Products in stock that have not gone out to a customer or production for the chosen period.',
        'never'        => 'Never',
        'period'       => 'Not moved for :days days',
        'period-field' => 'Period',

        'columns' => [
            'last-out' => 'Last went out',
        ],
    ],

    'forecast' => [
        'title'      => 'Stock forecast',
        'subheading' => 'On hand, plus receipts still to arrive, minus deliveries still to go out.',
        'short-only' => 'Short only',

        'columns' => [
            'incoming' => 'Incoming',
            'outgoing' => 'Outgoing',
            'forecast' => 'Forecast',
        ],
    ],

    'value' => [
        'title'      => 'Stock value',
        'subheading' => 'Value at the start of the period, what came in, what went out at cost, and value at the end, as recorded in the books.',
        'periodic'   => 'This company values stock at cost price, not as goods move, so there are no recorded stock values to show. Ask DEKA support to switch it under Inventory › Settings › Stock valuation.',
        'period'     => 'Period: :from to :until',
        'from'       => 'From',
        'until'      => 'Until',

        'columns' => [
            'opening-quantity' => 'Opening qty',
            'opening-value'    => 'Opening value',
            'in-quantity'      => 'In qty',
            'in-value'         => 'In value',
            'out-quantity'     => 'Out qty',
            'out-value'        => 'Out value (cost of goods)',
            'closing-quantity' => 'Closing qty',
            'closing-value'    => 'Closing value',
        ],
    ],
];
