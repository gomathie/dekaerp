<?php

return [
    'title'        => 'Shipment tracking',
    'loading'      => 'Loading your shipment…',
    'shipment'     => 'Shipment :number',
    'reference'    => 'Your reference: :reference',
    'eta'          => 'Expected delivery: :date',
    'delivered-at' => 'Delivered on :date',
    'history'      => 'Progress',
    'no-history'   => 'No progress recorded yet.',

    'unavailable' => [
        'title'   => 'Tracking not available',
        'message' => 'This tracking link is not valid or has expired. Ask the sender for a new one.',
    ],

    'mail' => [
        'track' => 'Track your shipment',
    ],

    'notices' => [
        'eta' => 'Expected delivery: :date.',

        'dispatched' => [
            'title' => 'Your shipment :number is on its way',
            'body'  => ':company has sent your shipment :number.',
        ],

        'out-for-delivery' => [
            'title' => 'Your shipment :number is out for delivery',
            'body'  => 'Your shipment :number from :company is out for delivery.',
        ],

        'delivered' => [
            'title' => 'Your shipment :number has been delivered',
            'body'  => 'Your shipment :number from :company has been delivered.',
        ],

        'failed' => [
            'title' => 'We could not deliver your shipment :number',
            'body'  => ':company could not deliver your shipment :number. They will contact you to arrange delivery.',
        ],
    ],

    'actions' => [
        'share' => [
            'label'        => 'Tracking link',
            'heading'      => 'Create a tracking link?',
            'description'  => 'Anyone with the link sees this shipment’s status and progress, never its charges, cargo or notes. It works for :days days. Copy it now: it is shown only once.',
            'notification' => 'Tracking link created. Copy it now: it is shown only once.',
            'whatsapp'      => 'Share on WhatsApp',
            'whatsapp-text' => 'Track your delivery :reference here: :url',
        ],
    ],
];
