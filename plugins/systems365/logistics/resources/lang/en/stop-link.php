<?php

return [
    'title'                  => 'Confirm delivery',
    'shipment'               => 'Shipment',
    'stop'                   => 'Stop',
    'confidential-shipment'  => 'Confidential shipment — cargo details not disclosed.',

    'ttl' => [
        '4'  => '4 hours',
        '8'  => '8 hours',
        '16' => '16 hours',
        '24' => '24 hours (1 day)',
        '48' => '48 hours (2 days)',
    ],

    'form' => [
        'recipient-name'      => 'Received by',
        'recipient-name-help' => 'The name of the person who took delivery.',
        'recipient-id'        => 'Recipient ID',
        'recipient-id-help'   => 'An ID or reference from the person receiving, as your company requires.',
        'photo'               => 'Photo',
        'photo-help'          => 'A photo of the delivered goods, the door, or the signed waybill.',
        'signature'           => 'Signature',
        'signature-help'      => 'Ask the recipient to sign in the box.',
        'signature-clear'     => 'Clear',
        'notes'               => 'Notes',
        'loaded'              => 'Loaded',
        'delivered'           => 'Delivered',
        'short'               => 'Short',
        'damaged'             => 'Damaged',
        'returned'            => 'Returned',
        'location'            => 'Attach my location',
        'location-attached'   => 'Location attached.',
        'location-failed'     => 'Location unavailable. You can still submit.',
        'submit'              => 'Confirm delivery',
        'submitting'          => 'Confirming…',
        'replay-notice'       => 'If the network drops, send again. The same form does not record a second delivery.',
    ],

    'done' => [
        'title'   => 'Delivery confirmed',
        'message' => 'Thank you. The delivery has been recorded and this link is now closed.',
    ],

    'expired' => [
        'title'   => 'This link is no longer valid',
        'message' => 'It may have expired, already been used, or been withdrawn. Ask the office for a new link.',
    ],

    'actions' => [
        'revoke-pod-link' => [
            'label'        => 'Cancel POD link',
            'heading'      => 'Cancel the proof of delivery link?',
            'description'  => 'Any link already sent for this shipment stops working immediately. Use this if a link went to the wrong number.',
            'notification' => '{0}There was no live link to cancel.|{1}Link cancelled.|[2,*]:count links cancelled.',
        ],
        'send-pod-link' => [
            'label'        => 'POD link',
            'heading'      => 'One-time proof of delivery link',
            'description'  => 'Share this link with the driver. It works once, for this stop only, and expires after :hours hours. Issuing a new link cancels any earlier one.',
            'copy'         => 'Copy link',
            'no-stop'      => 'This shipment has no delivery stop still open, so there is nothing to capture.',
            'notification' => 'Link issued.',
        ],
    ],
];
