<?php

use Systems365\WaterFactory\Filament\Clusters\Configurations;
use Systems365\WaterFactory\Filament\Clusters\Configurations\Resources\BaggerResource;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources\CloseoutResource;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources\ShiftResource;

$basic = ['view_any', 'view', 'create', 'update'];

return [
    'resources' => [
        'manage' => [
            // Plan 13 GF-3: 'issue_materials' covers handing out and taking back.
            ShiftResource::class => [...$basic, 'submit', 'reverse', 'issue_materials'],
            // Plan 13 GF-2: removing is a soft delete; no force delete.
            BaggerResource::class   => [...$basic, 'delete', 'restore'],
            CloseoutResource::class => [...$basic, 'close'],
        ],
    ],
    'pages' => [
        'exclude' => [
            WaterFactory::class,
            Configurations::class,
        ],
    ],
];
