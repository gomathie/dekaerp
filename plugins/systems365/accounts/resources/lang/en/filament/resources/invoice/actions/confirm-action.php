<?php

return [
    'title' => 'Confirm',

    'currency-summary' => [
        'total'       => 'Total :amount = :value at :rate.',
        'rate-date'   => 'This rate is for :date (the document date), not today.',
        'question'    => 'Confirm and post it?',
        'latest'      => 'At the latest rate, :rate of :date, it would be :value.',
        'use-latest'  => 'Post at the latest rate',
        'latest-note' => 'Posted at the latest rate, :rate of :date, instead of the rate for the document date.',
    ],

    'unused-credit' => [
        'question'   => 'This customer has :amount unused. Apply it?',
        'apply'      => 'Apply',
        'dont-apply' => 'Don\'t apply',
    ],

    'duplicate-reference' => 'Bill :names from this vendor already has the reference “:reference”. It may be the same invoice entered twice. Confirm anyway?',

    'notification' => [
        'error' => [
            'title' => 'Confirmation Error',
        ],
    ],
];
