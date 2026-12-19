<?php

return [
    'title'          => 'Print & Send',
    'confirms-draft' => 'Sending confirms this invoice: it leaves draft and gets its number.',

    'modal' => [
        'title' => 'Preview Invoice',

        'form' => [
            'partners'         => 'Customer',
            'subject'          => 'Subject',
            'description'      => 'Description',
            'files'            => 'Attachment',
            'attach-pdf'       => 'Attach the invoice PDF',
            'attach-statement' => 'Attach the customer statement',
            'copy-me'          => 'Send me a copy (:email)',
        ],

        'action' => [
            'submit' => [
                'title' => 'Send',
            ],
        ],

        'notification' => [
            'invoice-sent' => [
                'title'   => 'Invoice Sent',
                'body'    => 'Invoice has been sent successfully.',
                'sent-to' => 'Sent to :recipients.',
            ],

            'no-recipient' => [
                'title' => 'Nothing was sent',
                'body'  => 'None of the chosen contacts has an email address. Add one to the contact, or choose another contact.',
            ],
        ],
    ],

    'message' => [
        'subject'   => ':partner Invoice (Ref :number)',
        'greeting'  => 'Dear :name,',
        'body'      => 'Your invoice :number from :company for :amount is now available. Kindly arrange payment at your earliest convenience.',
        'bank'      => 'When making the payment, please reference :number for account :account.',
        'questions' => 'If you have any questions, feel free to reach out.',
        'regards'   => 'Best regards,',
    ],

    'card' => [
        'invoice'      => 'Invoice :number',
        'amount'       => 'Amount',
        'balance'      => 'Balance due',
        'invoice-date' => 'Invoice date',
        'due-date'     => 'Due date',
    ],
];
