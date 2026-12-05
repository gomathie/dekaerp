<?php

use Systems365\CustomerMessage\Filament\Resources\MessageResource;

/*
 * Permission names are <affix>_customer_message_message (the key is the
 * first namespace segment after Systems365, CustomerMessage). The settings page
 * carries page_customer_message_manage_settings.
 */

return [
    'resources' => [
        'manage' => [
            MessageResource::class => [
                'view_any',
                'view',
                'create',
                'update',
                'delete',
                'send',
            ],
        ],
        'exclude' => [],
    ],
];
