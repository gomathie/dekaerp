<?php

return [
    'navigation'      => 'Reporting',
    'export-complete' => 'Your sales export is ready: :count rows.',

    'analysis' => [
        'title'      => 'Sales analysis',
        'subheading' => 'Confirmed orders and invoices made without an order, in company currency. Group by customer, salesperson or month to see totals.',
        'export'     => 'Export to Excel',
        'sum'        => 'Total',
        'columns'    => [
            'reference'   => 'Order',
            'date'        => 'Date',
            'customer'    => 'Customer',
            'salesperson' => 'Salesperson',
            'untaxed'     => 'Untaxed',
            'total'       => 'Total',
        ],
        'groups' => [
            'customer'    => 'Customer',
            'salesperson' => 'Salesperson',
            'month'       => 'Month',
        ],
        'filters' => [
            'from'  => 'From',
            'until' => 'Until',
        ],
    ],

    'by-product' => [
        'title'      => 'Sales by product',
        'subheading' => 'Lines of confirmed orders and of invoices made without an order, in company currency. Group by product or category to see quantities and totals.',
        'export'     => 'Export to Excel',
        'sum'        => 'Total',
        'average'    => 'Average',
        'columns'    => [
            'product'        => 'Product',
            'category'       => 'Category',
            'order'          => 'Order or invoice',
            'date'           => 'Date',
            'customer'       => 'Customer',
            'sku'            => 'SKU',
            'country'        => 'Country',
            'unit-price'     => 'Unit price',
            'quantity'       => 'Quantity',
            'untaxed'        => 'Untaxed',
            'cost'           => 'Cost',
            'gross-margin'   => 'Gross margin',
            'margin-percent' => 'Margin %',
            'none'           => 'No product',
        ],
        'groups' => [
            'month'    => 'Month',
            'product'  => 'Product',
            'category' => 'Category',
        ],
        'stock' => [
            'heading'     => 'Stock and next month',
            'description' => 'For each product sold in this view: how many were sold, how many are in stock now, the suggested forecast for next month (the average sold per month over the last three full months, rounded up) and your own forecast, if you set one.',
            'product'     => 'Product',
            'sold'        => 'Sold',
            'on-hand'     => 'In stock',
            'suggested'   => 'Suggested (next month)',
            'forecast'    => 'Your forecast (next month)',
        ],
        'forecast' => [
            'action'     => 'Set forecast',
            'product'    => 'Product',
            'month'      => 'Month',
            'quantity'   => 'Forecast quantity',
            'saved'      => 'Forecast saved',
            'invalid'    => 'Choose this month or one of the next six, and a quantity of zero or more.',
            'suggestion' => 'Suggested: :quantity (average of the last three full months, rounded up). Keep it or type your own.',
            'all'        => [
                'action'      => 'Forecast all products',
                'description' => 'Every product sold in the last three full months gets its suggested forecast for the month you choose. Forecasts already set for that month are kept.',
                'done'        => 'Forecast set for :count products',
                'kept'        => 'Kept :count forecasts already set for that month.',
            ],
        ],
        'filters' => [
            'from'  => 'From',
            'until' => 'Until',
        ],
    ],
];
