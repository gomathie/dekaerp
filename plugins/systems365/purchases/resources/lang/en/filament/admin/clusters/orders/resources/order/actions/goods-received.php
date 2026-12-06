<?php

return [
    'label'       => 'Goods received',
    'description' => 'Mark every open receipt of this order as received. Stock rises at once.',
    'on-confirm'  => 'Goods received now (stock rises at once)',
    'success'     => 'Goods received. Stock is updated.',

    'partial' => [
        'title' => 'Some receipts are still open',
        'body'  => 'These receipts need more detail, such as a lot or serial number, before they can be received: :receipts.',
    ],

    'errors' => [
        'not-confirmed' => 'Confirm the order before receiving its goods.',
        'not-allowed'   => 'You may not change this purchase order.',
    ],
];
