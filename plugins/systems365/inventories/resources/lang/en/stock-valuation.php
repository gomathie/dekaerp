<?php

return [
    'opening'         => 'Opening stock value',
    'journal'         => 'Inventory Valuation',
    'fifo-start'      => 'Stock on hand at the start of FIFO',
    'fifo-correction' => 'Cost correction for goods sent before :reference',
    'errors'          => [
        'accounts-required' => 'Stock valuation needs the Accounts module.',
        'already-perpetual' => 'This company already records stock value as goods move.',
        'foreign-account'   => 'Choose accounts that belong to this company.',
    ],
];
