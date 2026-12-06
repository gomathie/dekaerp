<?php

return [
    'status' => [
        'draft'     => 'Draft',
        'scheduled' => 'Scheduled',
        'sending'   => 'Sending',
        'sent'      => 'Sent',
    ],

    'audience' => [
        'one'    => 'One customer',
        'tag'    => 'Customers with a tag',
        'all'    => 'All customers',
        'picked' => 'Pick customers',
    ],

    'recipient-status' => [
        'pending' => 'Waiting',
        'sent'    => 'Sent',
        'failed'  => 'Failed',
        'skipped' => 'Skipped',
    ],

    'channel' => [
        'sms'   => 'SMS',
        'email' => 'Email',
    ],

    'reason' => [
        'opted-out'      => 'Said no to messages',
        'no-number'      => 'No mobile number',
        'invalid-number' => 'Mobile number not usable',
        'no-email'       => 'No email address',
        'invalid-email'  => 'Email address not usable',
        'sms-failed'     => 'The SMS provider did not accept it',
        'email-failed'   => 'The mail server did not accept it',
    ],
];
