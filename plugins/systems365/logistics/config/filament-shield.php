<?php

use Systems365\Logistics\Filament\Clusters\Configurations;
use Systems365\Logistics\Filament\Clusters\Configurations\Resources\ExpenseCategoryResource;
use Systems365\Logistics\Filament\Clusters\Configurations\Resources\PackageTypeResource;
use Systems365\Logistics\Filament\Clusters\Configurations\Resources\RateCardResource;
use Systems365\Logistics\Filament\Clusters\Configurations\Resources\RateZoneResource;
use Systems365\Logistics\Filament\Clusters\Configurations\Resources\ServiceTypeResource;
use Systems365\Logistics\Filament\Clusters\Finance;
use Systems365\Logistics\Filament\Clusters\Finance\Resources\ExpenseResource;
use Systems365\Logistics\Filament\Clusters\Operations;
use Systems365\Logistics\Filament\Clusters\Operations\Resources\ShipmentResource;
use Systems365\Logistics\Filament\Clusters\Operations\Resources\TripResource;
use Systems365\Logistics\Filament\Clusters\Reporting;

/*
 * Every Logistics permission, including those of resources later packages add
 * (WP-2 ... WP-8a), so no package has to edit this file.
 *
 * Custom abilities live in resources.manage: PackageServiceProvider only merges
 * resources.manage and the exclude lists from a plugin config, so pages.manage
 * and custom_permissions would be ignored. Page permissions are generated
 * automatically as page_logistics_<page>.
 *
 * Vehicles, drivers and vehicle types are Fleet's since F0 (fleet's own
 * filament-shield.php).
 */

$basic = ['view_any', 'view', 'create', 'update'];
$delete = ['delete', 'delete_any'];
$forceDelete = ['force_delete', 'force_delete_any'];
$restore = ['restore', 'restore_any'];
$reorder = ['reorder'];

return [
    'resources' => [
        'manage' => [
            ShipmentResource::class => [
                ...$basic, ...$delete, ...$restore, ...$forceDelete,
                'confirm', 'assign', 'mark_picked_up', 'mark_delivered', 'capture_pod',
                'send_pod_link', 'cancel', 'create_opening', 'create_invoice', 'view_financials',
            ],
            TripResource::class              => [...$basic, ...$delete, ...$restore, ...$forceDelete, 'dispatch', 'complete'],
            ExpenseResource::class           => [...$basic, ...$delete, ...$restore, ...$forceDelete, 'approve', 'post_bill'],
            ServiceTypeResource::class       => [...$basic, ...$delete, ...$restore, ...$forceDelete, ...$reorder],
            PackageTypeResource::class       => [...$basic, ...$delete, ...$reorder],
            ExpenseCategoryResource::class   => [...$basic, ...$delete, ...$reorder],
            // WP-19 rate cards and their zones.
            RateCardResource::class          => [...$basic, ...$delete],
            RateZoneResource::class          => [...$basic, ...$delete],
        ],
        'exclude' => [],
    ],

    'pages' => [
        'exclude' => [
            Operations::class,
            Finance::class,
            Reporting::class,
            Configurations::class,
        ],
    ],
];
