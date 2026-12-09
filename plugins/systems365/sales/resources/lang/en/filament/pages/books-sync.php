<?php

return [
    'navigation' => 'Zoho Books',
    'title'      => 'Zoho Books',
    'intro'      => 'What you confirm, change or delete in DEKA is copied to your Zoho Books by itself. DEKA is where you work. Nothing comes back from Zoho.',

    'connect' => [
        'heading' => 'Connect your Zoho Books',
        'text'    => 'You sign in on Zoho’s own page. DEKA never sees your Zoho password. Customers, customer invoices, payments received and expenses are sent from today on.',
        'button'  => 'Connect Zoho Books',
    ],

    'organization' => [
        'heading' => 'Which organisation?',
        'text'    => 'Your Zoho sign-in has more than one organisation. Choose the one this company sends to.',
    ],

    'record' => [
        'label'          => 'Zoho Books',
        'sent'           => 'In Zoho Books',
        'waiting'        => 'Waiting to be sent',
        'failed'         => 'Not sent to Zoho Books',
        'failed-because' => 'Not sent to Zoho Books: :reason',
    ],

    'status' => [
        'connected' => 'Connected. Sending since :date.',
        'paused'    => 'Zoho’s call limit is reached. Sending continues :time.',
        'broken'    => 'Zoho no longer accepts the sign-in. Connect again to continue; nothing is lost.',
    ],

    'counts' => [
        'sent-today' => 'Sent today',
        'waiting'    => 'Waiting',
        'not-sent'   => 'Not sent',
    ],

    'not-sent' => [
        'heading' => 'Not sent to Zoho',
        'none'    => 'Everything is in Zoho.',
    ],

    'recent' => [
        'heading' => 'Last sent',
        'none'    => 'Nothing sent yet.',
    ],

    'kinds' => [
        'customer' => 'Customer',
        'invoice'  => 'Invoice',
        'payment'  => 'Payment',
        'expense'  => 'Expense',
    ],

    'states' => [
        'sent'    => 'sent',
        'void'    => 'voided',
        'deleted' => 'deleted',
    ],

    'actions' => [
        'retry'              => 'Retry',
        'retry-all'          => 'Retry all',
        'skip'               => 'Leave out',
        'skip-confirm'       => 'Leave this out? DEKA will not send it. Enter it in Zoho by hand if it belongs there.',
        'disconnect'         => 'Disconnect',
        'disconnect-confirm' => 'Disconnect Zoho Books? DEKA stops sending. What is already in Zoho stays.',
        'reconnect'          => 'Connect again',
        'cancel'             => 'Cancel',
    ],

    'notices' => [
        'connected'    => 'Zoho Books is connected.',
        'disconnected' => 'Zoho Books is disconnected.',
        'retrying'     => 'Sending again.',
    ],

    'errors' => [
        'not-allowed'     => 'Only a company administrator can manage the Zoho Books connection.',
        'not-configured'  => 'Zoho Books is not available yet. Ask DEKA support to switch it on.',
        'state'           => 'The answer from Zoho could not be matched to your sign-in. Press Connect again.',
        'cancelled'       => 'The Zoho sign-in was not completed.',
        'no-token'        => 'Zoho did not give a lasting sign-in. Press Connect again and allow access.',
        'no-organization' => 'This Zoho sign-in has no Zoho Books organisation.',
        'organization'    => 'Choose one of the organisations listed.',
        'sign-in'         => 'Zoho no longer accepts the sign-in. Connect again.',
        'limit'           => 'Zoho’s call limit is reached.',
        'unavailable'     => 'Zoho did not answer. DEKA will try again.',
        'refused'         => 'Zoho refused this record.',
        'unexpected'      => 'Something went wrong on our side. DEKA support has been told.',
        'currency'        => 'It is in another currency than the company’s. Enter it in Zoho by hand.',
        'contact'         => 'Its customer has no name.',
        'several-taxes'   => 'A line has more than one tax. Enter it in Zoho by hand.',
        'tax'             => 'Zoho has no tax named “:name”. Give the tax the same name in both, then retry.',
        'account'         => 'Zoho has no account named “:name”. Give the account the same name in both, then retry.',
        'invoice-waiting' => 'Invoice :number is still being sent.',
        'invoice-missing' => 'Invoice :number is not in Zoho. Enter the payment in Zoho by hand, then leave it out here.',
        'shared-payment'  => 'It shares one Zoho payment with other invoices. Change it in Zoho by hand.',
        'total'           => 'The total is :deka in DEKA and :zoho in Zoho. Check the discount and tax, then retry.',
        'other-organization' => 'This company is already linked to another Zoho organisation. Choose that one, or ask DEKA support.',
    ],
];
