<?php

return [
    'notification' => [
        'title' => 'Invoice created',
        'body'  => 'The invoice has been created successfully.',
    ],

    'direct-sale' => [
        'button'           => 'New direct sale',
        'walk-in-customer' => 'Walk-in Customer',
    ],

    'receipt' => [
        'label'     => 'Print receipt',
        'heading'   => 'Receipt',
        'title'     => 'Receipt',
        'number'    => 'Receipt no.',
        'date'      => 'Date',
        'customer'  => 'Customer',
        'served-by' => 'Served by',
        'item'      => 'Item',
        'qty'       => 'Qty',
        'amount'    => 'Amount',
        'subtotal'  => 'Subtotal',
        'tax'       => 'Tax',
        'total'     => 'Total',
        'paid'      => 'Paid',
        'balance'   => 'Balance due',
        'thank-you' => 'Thank you for your business.',
    ],

    'sale-currency' => [
        'heading'                  => 'What currency was this sale in?',
        'description'              => 'Choose the currency the customer pays in. The document is issued in it, and its value in your company currency is shown beside the totals.',
        'base'                     => ':code (company currency)',
        'continue'                 => 'Continue',
        'which'                    => 'Which currency is this sale in?',
        'choose-first'             => 'Choose the currency first.',
        'last-used'                => ':currency · last used',
        'contact-currency'         => 'This customer\'s currency',
        'change-currency'          => 'Change',
        'chips-tooltip'            => 'The currency the customer pays in. The invoice is issued in it, and its value in your company currency is shown beside the totals. "Last used" marks the currency of this customer\'s previous invoice.',
        'contact-currency-tooltip' => 'Set on this customer\'s contact. Choose Change to bill this sale in another currency; the contact stays as it is.',
        'rate'                     => 'Exchange rate',
        'feed'                     => 'Today\'s rate from the daily feed, dated :date. Change it if you agreed another rate.',
        'stale'                    => 'The latest rate on file is from :date, more than 3 days ago. Check it before you continue.',
        'no-rate'                  => 'There is no rate on file for this currency. Type the rate you agreed.',
        'chatter'                  => 'Exchange rate confirmed when the invoice was created: :rate.',
        'chatter-order'            => 'Exchange rate confirmed when the quotation was created: :rate.',
        'change'                   => 'Currency and rate',
        'kept'                     => 'Rate kept for this sale: :rate.',
        'kept-by'                  => 'Rate kept for this sale: :rate, confirmed by :name.',
        'dropped'                  => 'The rate you confirmed was for another currency, so this document uses the day\'s rate.',
    ],

    'form' => [
        'actions' => [
            'create-and-confirm' => 'Create and confirm',
            'save-draft'         => 'Save as draft',
        ],
    ],
];
