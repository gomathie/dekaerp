<?php

return [
    'model'      => 'Difference',
    'navigation' => [
        'title' => 'Differences',
    ],
    'columns' => [
        'kind'       => 'What',
        'quantity'   => 'Quantity',
        'amount'     => 'Amount',
        'state'      => 'Status',
        'opened'     => 'Found',
        'decided-by' => 'Decided by',
        'reason'     => 'Reason',
        'charged'    => 'Charged to',
    ],
    'actions' => [
        'decide' => [
            'label'        => 'Decide',
            'decision'     => 'Decision',
            'write-off'    => 'Write it off',
            'charge'       => 'Charge it to a person',
            'person'       => 'Person',
            'notification' => 'Decision recorded.',
        ],
        'undo' => [
            'label'        => 'Undo decision',
            'reason'       => 'Why is the decision wrong?',
            'notification' => 'Decision undone. The difference is open again.',
        ],
        'change' => [
            'label'        => 'Edit decision',
            'notification' => 'Decision changed.',
        ],
    ],
];
