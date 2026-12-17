<?php

use Systems365\Inventory\Filament\Clusters\Configurations;
use Systems365\Inventory\Filament\Clusters\Configurations\Resources\LocationResource;
use Systems365\Inventory\Filament\Clusters\Configurations\Resources\OperationTypeResource;
use Systems365\Inventory\Filament\Clusters\Configurations\Resources\PackageTypeResource;
use Systems365\Inventory\Filament\Clusters\Configurations\Resources\PackagingResource;
use Systems365\Inventory\Filament\Clusters\Configurations\Resources\ProductAttributeResource;
use Systems365\Inventory\Filament\Clusters\Configurations\Resources\ProductCategoryResource;
use Systems365\Inventory\Filament\Clusters\Configurations\Resources\RouteResource;
use Systems365\Inventory\Filament\Clusters\Configurations\Resources\RuleResource;
use Systems365\Inventory\Filament\Clusters\Configurations\Resources\StorageCategoryResource;
use Systems365\Inventory\Filament\Clusters\Configurations\Resources\UOMCategoryResource;
use Systems365\Inventory\Filament\Clusters\Configurations\Resources\WarehouseResource;
use Systems365\Inventory\Filament\Clusters\Operations;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\DeliveryResource;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\DropshipResource;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\InternalResource;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\MaterialRequestResource;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\OperationResource;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\PickBatchResource;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\QuantityResource;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\ReceiptResource;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\ReplenishmentResource;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\ScrapResource;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\StockCountResource;
use Systems365\Inventory\Filament\Clusters\Products;
use Systems365\Inventory\Filament\Clusters\Products\Resources\LotResource;
use Systems365\Inventory\Filament\Clusters\Products\Resources\PackageResource;
use Systems365\Inventory\Filament\Clusters\Products\Resources\ProductResource;

$basic = ['view_any', 'view', 'create', 'update'];
$delete = ['delete', 'delete_any'];
$forceDelete = ['force_delete', 'force_delete_any'];
$restore = ['restore', 'restore_any'];
$reorder = ['reorder'];

return [
    'resources' => [
        'manage' => [
            PackagingResource::class        => [...$basic, ...$delete, ...$reorder],
            ReceiptResource::class          => [...$basic, ...$delete],
            DeliveryResource::class         => [...$basic, ...$delete],
            InternalResource::class         => [...$basic, ...$delete],
            DropshipResource::class         => [...$basic, ...$delete],
            QuantityResource::class         => [...$basic, ...$delete],
            ScrapResource::class            => [...$basic, ...$delete],
            StockCountResource::class       => [...$basic, ...$delete, 'apply'],
            MaterialRequestResource::class  => [...$basic, ...$delete, 'approve'],
            PickBatchResource::class        => [...$basic, ...$delete, 'validate'],
            PackageResource::class          => [...$basic, ...$delete],
            // Release is a separate ability from update: seeing or editing a
            // lot is not the same as letting a held batch leave stock.
            LotResource::class              => [...$basic, ...$delete, 'release'],
            WarehouseResource::class        => [...$basic, ...$delete, ...$restore, ...$forceDelete, ...$reorder],
            LocationResource::class         => [...$basic, ...$delete, ...$restore, ...$forceDelete],
            OperationTypeResource::class    => [...$basic, ...$delete, ...$restore, ...$forceDelete, ...$reorder],
            RuleResource::class             => [...$basic, ...$delete, ...$restore, ...$forceDelete, ...$reorder],
            StorageCategoryResource::class  => [...$basic, ...$delete, ...$reorder],
            ProductCategoryResource::class  => [...$basic, ...$delete],
            ProductAttributeResource::class => [...$basic, ...$delete, ...$restore, ...$forceDelete, ...$reorder],
            PackageTypeResource::class      => [...$basic, ...$delete, ...$reorder],
            RouteResource::class            => [...$basic, ...$delete, ...$restore, ...$forceDelete, ...$reorder],
            ReplenishmentResource::class    => [...$basic, ...$delete, ...$restore, ...$forceDelete],
            ProductResource::class          => [...$basic, ...$delete, ...$restore, ...$forceDelete, ...$reorder],
            UOMCategoryResource::class      => [...$basic, ...$delete],
        ],
        'exclude' => [
            OperationResource::class,
        ],
    ],

    'pages' => [
        'exclude' => [
            Configurations::class,
            Operations::class,
            Products::class,
        ],
    ],
];
