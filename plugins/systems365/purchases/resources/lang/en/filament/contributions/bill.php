<?php

return [
    'linked-order' => [
        'label' => 'Purchase order',
    ],

    'goods' => [
        'label'    => 'Goods',
        'waiting'  => 'Waiting to be received',
        'received' => 'Received',
        'confirm'  => 'Mark the goods of this bill\'s purchase order as received. Stock rises at once.',
    ],

    'landed-cost' => [
        'label'       => 'Add to stock cost',
        'heading'     => 'Add freight, duty or clearing to stock cost',
        'description' => 'The chosen charges are shared between the goods received on the chosen shipments, by their value. Goods still in stock cost more; goods already sold add to cost of goods sold.',
        'lines'       => 'Charges on this bill',
        'orders'      => 'Shipment (purchase order)',
        'orders-hint' => 'Every shipment carries its own freight, duty and clearing. The order this bill belongs to is preselected.',
        'submit'      => 'Add to stock cost',
        'done'        => 'Added to stock cost.',
        'applied'     => 'Added to stock cost',
        'entry'       => 'Landed cost :bill → :orders',
        'reversed'    => 'Landed cost of :bill taken back',

        'split-for'           => 'Share :charge',
        'split-label'         => 'Share it',
        'description-expense' => 'This payment (duty, port charges) is shared between the goods received on the chosen shipments. Goods still in stock cost more; goods already sold add to cost of goods sold.',

        'split' => [
            'value'    => 'By value',
            'quantity' => 'By quantity',
            'weight'   => 'By weight',
            'equal'    => 'Equally',
        ],

        'summary' => [
            'title'          => 'Landed cost',
            'charge'         => 'Charge',
            'split'          => 'Shared',
            'amount'         => 'Amount',
            'total'          => 'Total landed cost',
            'product'        => 'Product',
            'quantity'       => 'Received',
            'goods-unit'     => 'Goods per unit',
            'landed-unit'    => 'Landed per unit',
            'total-unit'     => 'Cost per unit',
            'shipment-total' => 'Shipment total',
        ],

        'errors' => [
            'not-available'         => 'Landed costs need a confirmed supplier bill in a company that records stock value as goods move.',
            'not-allowed'           => 'You may not change this bill.',
            'no-lines'              => 'Choose at least one charge from this bill that is not yet in stock cost.',
            'no-orders'             => 'Choose a shipment with goods received.',
            'not-available-expense' => 'Landed costs need a posted expense in a company that records stock value as goods move.',
            'not-allowed-expense'   => 'You may not change this expense.',
            'no-weight'             => 'The chosen shipments have no product weights. Enter weights on the products, or share the cost another way.',
            'no-goods'              => 'The chosen shipments have no received goods with a value to share the cost on.',
        ],
    ],
];
