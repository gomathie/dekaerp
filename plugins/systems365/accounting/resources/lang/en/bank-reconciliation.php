<?php

return [
    'statement-name' => 'Statement :from to :to',
    'entry-label'    => 'Bank statement line',

    'fields' => [
        'date'            => 'date',
        'amount'          => 'amount',
        'balance'         => 'balance',
        'opening-balance' => 'Opening balance',
        'closing-balance' => 'Closing balance',
    ],

    'errors' => [
        'not-allowed'            => 'You cannot reconcile this bank account.',
        'not-a-bank-journal'     => 'Choose a bank or cash journal.',
        'foreign-currency'       => 'This journal uses a foreign currency. Only bank accounts in the company currency can be reconciled for now.',
        'missing-bank-account'   => 'This journal has no bank account set. Set its default account first.',
        'empty-file'             => 'The file has no statement lines.',
        'too-many-rows'          => 'The file has more than :max lines. Split it into smaller statements.',
        'bad-row'                => 'Line :row: the :field cannot be read. Check the column numbers and the date format.',
        'already-reconciled'     => 'This line is already reconciled.',
        'payment-does-not-match' => 'That payment does not match this line: it must be in the same bank journal, for the same amount and direction, and not already matched.',
        'expense-does-not-match' => 'That expense does not match this line: it must be paid from the same bank account, for the same amount, within a few days of the line, and not already matched.',
        'account-not-allowed'    => 'That account cannot be used here. Customer and supplier accounts are settled by matching a payment.',
        'not-template'           => 'An Excel file must use the DEKA statement template. Download it from this dialog, or import your bank\'s file as CSV.',
        'template-value'         => 'Line :row: :field cannot be read. Write amounts with a dot and no currency sign, for example 1250.50.',
        'template-date'          => 'Line :row: write the date as YYYY-MM-DD, for example 2026-11-30.',
        'template-required'      => 'Line :row: Date, Description and Money in or Money out are required.',
        'template-both'          => 'Line :row: put the amount in Money in or in Money out, not both.',
        'template-formula'       => 'Line :row: :column starts with a character that spreadsheets run as a formula. Remove it and import again.',
        'template-currency'      => 'This statement is in :file, but the bank account is in :journal. Import it into an account in :file.',
        'template-unbalanced'    => 'The statement does not add up: opening balance :opening plus money in :in minus money out :out is :computed, but the closing balance is :closing (difference :difference).',
        'nothing-new'            => 'Every line of this file is already imported: their references are already on this bank account.',
    ],
];
