<?php

return [
    'title'             => 'Stock valuation',
    'no-company'        => 'No company selected',
    'method'            => 'Method',
    'periodic'          => 'Periodic: purchases are cost when billed',
    'perpetual'         => 'Perpetual: stock value follows the goods',
    'since'             => 'Since :date',
    'movements'         => 'Valued movements',
    'value'             => 'Stock value',
    'explain-periodic'  => 'Purchases count as cost when the bill is entered. Profit is right only in months when stock stays level.',
    'explain-perpetual' => 'Each receipt, delivery, count and scrap records its value and a journal entry in the Inventory Valuation journal. Deliveries book cost of goods sold, so record a delivery for every sale of goods.',
    'switch'            => [
        'label'             => 'Switch to perpetual',
        'description'       => "Records the value of stock on hand now, at each product's cost price, against the opening account, then values every movement from now on. This cannot be undone from this page.",
        'valuation'         => 'Stock valuation account',
        'input'             => 'Stock interim (received) account',
        'cost'              => 'Cost of goods sold account',
        'opening'           => 'Opening balance account',
        'opening-help'      => 'Usually the equity account for opening balances; the stock on hand was already counted as cost in earlier months.',
        'opening-date'      => 'Opening entry date',
        'opening-date-help' => "Today for a fresh start. To correct a purchase that was booked as an expense, use that bill's date and choose its expense account above.",
        'no-company'        => 'Choose a company first: the switch applies to the company you are working in.',
        'done'              => 'Switched. :count products valued at opening.',
        'refused'           => 'Only an active Super Admin can switch stock valuation.',
    ],
];
