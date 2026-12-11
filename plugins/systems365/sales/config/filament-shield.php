<?php

use Systems365\Sale\Filament\Clusters\Configuration;
use Systems365\Sale\Filament\Clusters\Configuration\Resources\ActivityPlanResource;
use Systems365\Sale\Filament\Clusters\Configuration\Resources\ActivityTypeResource;
use Systems365\Sale\Filament\Clusters\Configuration\Resources\CurrencyResource;
use Systems365\Sale\Filament\Clusters\Configuration\Resources\PackagingResource;
use Systems365\Sale\Filament\Clusters\Configuration\Resources\ProductAttributeResource;
use Systems365\Sale\Filament\Clusters\Configuration\Resources\ProductCategoryResource;
use Systems365\Sale\Filament\Clusters\Configuration\Resources\TagResource;
use Systems365\Sale\Filament\Clusters\Configuration\Resources\TeamResource;
use Systems365\Sale\Filament\Clusters\Configuration\Resources\UOMCategoryResource;
use Systems365\Sale\Filament\Clusters\Orders;
use Systems365\Sale\Filament\Clusters\Orders\Pages\DirectSale;
use Systems365\Sale\Filament\Clusters\Orders\Resources\CustomerResource;
use Systems365\Sale\Filament\Clusters\Orders\Resources\OrderResource;
use Systems365\Sale\Filament\Clusters\Orders\Resources\QuotationResource;
use Systems365\Sale\Filament\Clusters\Products;
use Systems365\Sale\Filament\Clusters\Products\Resources\ProductResource;
use Systems365\Sale\Filament\Clusters\ToInvoice;
use Systems365\Sale\Filament\Clusters\ToInvoice\Resources\OrderToInvoiceResource;
use Systems365\Sale\Filament\Clusters\ToInvoice\Resources\OrderToUpsellResource;

$basic = ['view_any', 'view', 'create', 'update'];
$delete = ['delete', 'delete_any'];
$forceDelete = ['force_delete', 'force_delete_any'];
$restore = ['restore', 'restore_any'];
$reorder = ['reorder'];

return [
    'resources' => [
        'manage' => [
            QuotationResource::class        => [...$basic, ...$delete, ...$restore, ...$forceDelete],
            OrderResource::class            => [...$basic, ...$delete, ...$restore, ...$forceDelete],
            OrderToInvoiceResource::class   => [...$basic, ...$delete, ...$restore, ...$forceDelete],
            OrderToUpsellResource::class    => [...$basic, ...$delete, ...$restore, ...$forceDelete],
            CustomerResource::class         => [...$basic, ...$delete, ...$restore, ...$forceDelete],
            ProductResource::class          => [...$basic, ...$delete, ...$restore, ...$forceDelete, ...$reorder],
            ActivityPlanResource::class     => [...$basic, ...$delete, ...$restore, ...$forceDelete],
            ActivityTypeResource::class     => [...$basic, ...$delete, ...$restore, ...$forceDelete, ...$reorder],
            TeamResource::class             => [...$basic, ...$delete, ...$restore, ...$forceDelete, ...$reorder],
            ProductCategoryResource::class  => [...$basic, ...$delete],
            ProductAttributeResource::class => [...$basic, ...$delete, ...$restore, ...$forceDelete, ...$reorder],
            TagResource::class              => [...$basic, ...$delete],
            PackagingResource::class        => [...$basic, ...$delete, ...$reorder],
            CurrencyResource::class         => [...$basic, ...$delete],
            UOMCategoryResource::class      => [...$basic, ...$delete],
        ],
        'exclude' => [],
    ],

    'pages' => [
        'exclude' => [
            Configuration::class,
            Orders::class,
            // A link to the invoice form; it checks the invoice create permission.
            DirectSale::class,
            Products::class,
            ToInvoice::class,
        ],
    ],
];
