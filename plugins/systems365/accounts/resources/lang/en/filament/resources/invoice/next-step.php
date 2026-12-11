<?php

return [
    'status' => [
        'draft'            => 'Draft',
        'overdue'          => 'Overdue by :days day|Overdue by :days days',
        'partly-overdue'   => 'Partly paid · overdue by :days day|Partly paid · overdue by :days days',
        'due-today'        => 'Due today',
        'partly-due-today' => 'Partly paid · due today',
        'due-in'           => 'Due in :days day|Due in :days days',
        'partly-due-in'    => 'Partly paid · due in :days day|Partly paid · due in :days days',
    ],

    'message' => [
        'draft'   => 'Not sent yet. Confirm it when it is ready, or use Print & Send: sending also confirms it.',
        'overdue' => 'Payment is overdue. Send a reminder, or record the payment if it has arrived.',
        'open'    => 'Send it to the customer, and record the payment when it arrives.',
    ],

    'summary' => [
        'paid-on'    => 'Paid on :date',
        'amount-due' => 'Amount due',
    ],
];
