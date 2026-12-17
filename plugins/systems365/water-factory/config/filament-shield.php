<?php

use Systems365\WaterFactory\Filament\Clusters\Configurations;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources\ShiftResource;

$basic = ['view_any', 'view', 'create', 'update'];

return [
    'resources' => [
        'manage' => [
            ShiftResource::class => [...$basic, 'submit', 'reverse'],
            \Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources\CloseoutResource::class => [...$basic, 'close'],
        ],
    ],
    'pages' => [
        'exclude' => [
            WaterFactory::class,
            Configurations::class,
        ],
    ],
];
