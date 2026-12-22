<?php

use Systems365\WaterFactory\Filament\Clusters\Configurations;
use Systems365\WaterFactory\Filament\Clusters\Configurations\Resources\BaggerResource;
use Systems365\WaterFactory\Filament\Clusters\Configurations\Resources\CreditCustomerResource;
use Systems365\WaterFactory\Filament\Clusters\Configurations\Resources\GateDriverResource;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources\CloseoutResource;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources\DifferenceResource;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources\FactoryDayResource;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources\GateCollectionResource;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources\GateLoadResource;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources\GateSaleResource;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources\ShiftResource;

$basic = ['view_any', 'view', 'create', 'update'];

return [
    'resources' => [
        'manage' => [
            // Plan 13 GF-3: 'issue_materials' covers handing out and taking back.
            ShiftResource::class => [...$basic, 'submit', 'reverse', 'issue_materials'],
            // Plan 13 GF-2: removing is a soft delete; no force delete.
            // Plan 13 GF-5: sell at the gate, and load what was sold.
            GateSaleResource::class       => ['view_any', 'view', 'create', 'load'],
            // Plan 13 GF-7 and D-GF-16: record, count in, and record for a guard who phoned it in.
            GateCollectionResource::class => ['view_any', 'view', 'create', 'handover', 'record_for_others'],
            FactoryDayResource::class => ['view_any', 'view', 'close'],
            DifferenceResource::class => ['view_any', 'view', 'decide'],
            CreditCustomerResource::class => [...$basic, 'delete'],
            GateDriverResource::class     => [...$basic, 'delete', 'restore'],
            BaggerResource::class         => [...$basic, 'delete', 'restore'],
            CloseoutResource::class       => [...$basic, 'close'],
        ],
        // Plan 13 GF-6: gate loads use the gate sale permissions (GateLoadPolicy).
        'exclude' => [
            GateLoadResource::class,
        ],
    ],
    'pages' => [
        'exclude' => [
            WaterFactory::class,
            Configurations::class,
        ],
    ],
];
