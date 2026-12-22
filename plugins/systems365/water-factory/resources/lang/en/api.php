<?php

return [
    'not-passed'         => 'Not passed: :checks.',
    'not-waiting'        => 'This batch is not waiting for a check.',
    'own-order'          => 'A shift makes its own production order. Send the product instead.',
    'shift-exists'       => 'This shift is already recorded for that day.',
    'material-not-used'  => 'One of the materials is not used for this product.',
    'material-missing'   => 'Give the quantity used of: :products.',
    'key-required'       => 'Send an Idempotency-Key header with every write.',
    'below-stock'        => 'Loaded below the stock on record; the office will check the count.',
    'loaded-at-range'    => 'The loading time must be within the last 72 hours.',
    'collected-at-range' => 'The time the money was taken must be within the last 72 hours.',
    'difference-source'  => [
        'BagCheck'     => 'Bag check',
        'FactoryDay'   => 'Factory day',
        'GateHandover' => 'Handover',
    ],
];
