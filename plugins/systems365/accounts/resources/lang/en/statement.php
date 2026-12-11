<?php

return [
    'title'    => 'Customer statement',
    'customer' => 'Customer: :name',
    'as-of'    => 'As of :date',
    'currency' => 'Currency: :currency',
    'total'    => 'Total due',
    'empty'    => 'Nothing is open: this customer owes nothing.',
    'ageing'   => 'Ageing',
    'note'     => 'Invoices add to the balance; credit notes and payments not yet matched to an invoice reduce it.',
    'file'     => 'statement-:name',

    'columns' => [
        'date'         => 'Date',
        'number'       => 'Number',
        'due'          => 'Due date',
        'days-overdue' => 'Days overdue',
        'amount'       => 'Amount',
        'balance'      => 'Balance due',
    ],

    'buckets' => [
        'current'  => 'Current',
        'period_1' => '1–30 days',
        'period_2' => '31–60 days',
        'period_3' => '61–90 days',
        'older'    => 'Over 90 days',
        'total'    => 'Total',
    ],
];
