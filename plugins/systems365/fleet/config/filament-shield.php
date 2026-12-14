<?php

use Systems365\Fleet\Filament\Clusters\Configurations;
use Systems365\Fleet\Filament\Clusters\Configurations\Resources\VehicleTypeResource;
use Systems365\Fleet\Filament\Clusters\Fleet;
use Systems365\Fleet\Filament\Clusters\Fleet\Resources\DriverResource;
use Systems365\Fleet\Filament\Clusters\Fleet\Resources\VehicleBookingResource;
use Systems365\Fleet\Filament\Clusters\Fleet\Resources\VehicleResource;

/*
 * Every Fleet permission. Names are <affix>_fleet_<subject>; before F0 they
 * were <affix>_logistics_<subject>, and Logistics' handover migration copied
 * every role's old grant to the new name.
 */

$basic = ['view_any', 'view', 'create', 'update'];
$delete = ['delete', 'delete_any'];
$forceDelete = ['force_delete', 'force_delete_any'];
$restore = ['restore', 'restore_any'];

return [
    'resources' => [
        'manage' => [
            VehicleResource::class     => [...$basic, ...$delete, ...$restore, ...$forceDelete],
            DriverResource::class      => [...$basic, ...$delete, ...$restore, ...$forceDelete],
            VehicleTypeResource::class => [...$basic, ...$delete, 'reorder'],
            // Plan B2: bookings change only through VehicleBookingService,
            // so no update or delete; approve and manage are its own rules.
            VehicleBookingResource::class => ['view_any', 'view', 'create', 'approve', 'manage'],
        ],
        'exclude' => [],
    ],

    'pages' => [
        'exclude' => [
            Fleet::class,
            Configurations::class,
        ],
    ],
];
