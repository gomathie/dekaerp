<?php

return [
    'base-currency' => [
        'title'       => 'Base currency',
        'description' => 'Change the accounting currency of a company that already has entries. Super Admin only, and recorded in the activity log.',
        'action'      => 'Change base currency',
        'warning'     => 'This company has :count posted entries. They keep their own currency and rate, but reports from now on use the new base currency. The change, your name and your reason are recorded.',
        'changed'     => 'Base currency changed',
        'fields'      => [
            'currency'           => 'New base currency',
            'reason'             => 'Reason',
            'move-journals'      => 'Move empty cash and bank journals too',
            'move-journals-help' => 'Cash and bank journals in the old currency with no entries yet change to the new one. Journals with entries keep their currency.',
        ],
    ],

    'sale-currency' => [
        'title'       => 'Currency question on new invoices',
        'description' => 'For companies that sell in more than one currency.',
        'field'       => 'Ask which currency each sale is in',
        'helper'      => 'A new invoice, quotation or sales order first asks for the currency and, for a foreign one, confirms the day\'s exchange rate. Only asked when the company has more than one currency.',
    ],

    'goods-cost' => [
        'title'       => 'Cost of goods sold account',
        'description' => 'For companies that buy goods to resell.',
        'field'       => 'Default cost of goods sold account',
        'helper'      => 'Used for goods bought on a bill when the product and its category have no account. Leave empty to use the first cost of goods sold account in the chart.',
    ],

    'accounting-setup' => [
        'title'        => 'Accounting is not set up',
        'description'  => 'This company has no chart of accounts or sales and purchase journals yet, so it cannot invoice or take payments.',
        'action'       => 'Set up accounting',
        'done'         => 'Accounting is set up. The company can invoice now.',
        'not-possible' => 'Accounting could not be set up: there is no company to copy the chart of accounts from.',
        'refused'      => 'You may not set up accounting for this company.',
    ],

    'write-off' => [
        'title'       => 'Write-off account',
        'description' => 'Where Write off records an unpaid balance on a customer invoice.',
        'field'       => 'Write-off account',
        'helper'      => 'Usually a bad debts expense account. Every write-off of this company goes to it; it cannot be changed in the write-off dialog. Leave empty to turn Write off off.',
    ],
];
