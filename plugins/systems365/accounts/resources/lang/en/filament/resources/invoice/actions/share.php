<?php

return [
    'menu' => 'Share',
    'create' => 'Share link',
    'heading' => 'Share invoice link',
    'generate' => 'Generate link',
    'warning' => 'Anyone who has the link can view, print and download this invoice until the link expires. Send it only to the customer.',
    'created' => 'Link created. Copy it now: it will not be shown again.',
    'copy' => 'Copy link',
    'whatsapp'      => 'Share on WhatsApp',
    'whatsapp-text' => 'Here is your invoice :number: :url',
    'disable' => 'Disable all links',
    'disable-description' => 'The :count working link(s) of this invoice will stop working at once.',
    'disabled' => ':count link(s) disabled.',
    'expiry-out-of-range' => 'Choose an expiry date after today and at most :days days ahead.',
    'refused' => 'You cannot share this invoice. Only a posted customer invoice can be shared, by someone who may edit it.',
    'fields' => [
        'expires-on' => 'Link expires on',
        'expires-on-help' => 'At most :days days from today.',
    ],
    'history' => [
        'created' => ':name created a share link valid until :date.',
        'revoked' => ':name disabled :count share link(s).',
    ],
];
