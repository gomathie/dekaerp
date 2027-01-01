<?php

use Systems365\Purchase\Filament\Admin\Clusters\Configurations;
use Systems365\Purchase\Filament\Admin\Clusters\Configurations\Resources\CurrencyResource;
use Systems365\Purchase\Filament\Admin\Clusters\Configurations\Resources\PackagingResource;
use Systems365\Purchase\Filament\Admin\Clusters\Configurations\Resources\ProductAttributeResource;
use Systems365\Purchase\Filament\Admin\Clusters\Configurations\Resources\ProductCategoryResource;
use Systems365\Purchase\Filament\Admin\Clusters\Configurations\Resources\UOMCategoryResource;
use Systems365\Purchase\Filament\Admin\Clusters\Configurations\Resources\VendorPriceResource;
use Systems365\Purchase\Filament\Admin\Clusters\Orders;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\OrderResource;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\PurchaseAgreementResource;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\PurchaseOrderResource;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\QuotationResource;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\VendorResource;
use Systems365\Purchase\Filament\Admin\Clusters\Products;
use Systems365\Purchase\Filament\Admin\Clusters\Products\Resources\ProductResource;
use Systems365\Purchase\Filament\Customer\Clusters\Account\Resources\OrderResource as AccountOrderResource;
use Systems365\Purchase\Filament\Customer\Clusters\Account\Resources\PurchaseOrderResource as AccountPurchaseOrderResource;
use Systems365\Purchase\Filament\Customer\Clusters\Account\Resources\QuotationResource as AccountQuotationResource;

$basic = ['view_any', 'view', 'create', 'update'];
$delete = ['delete', 'delete_any'];
$forceDelete = ['force_delete', 'force_delete_any'];
$restore = ['restore', 'restore_any'];
$reorder = ['reorder'];

return [
    'resources' => [
        'manage' => [
            QuotationResource::class            => [...$basic, ...$delete],
            // 'approve' (UF-047, upstream #1909): approving an order over the
            // approval limit is its own permission, approve_purchase_purchase::order.
            PurchaseOrderResource::class        => [...$basic, ...$delete, 'approve'],
            PurchaseAgreementResource::class    => [...$basic, ...$delete, ...$restore, ...$forceDelete],
            VendorResource::class               => [...$basic, ...$delete, ...$restore, ...$forceDelete],
            VendorPriceResource::class          => [...$basic, ...$delete, ...$reorder],
            ProductCategoryResource::class      => [...$basic, ...$delete],
            ProductAttributeResource::class     => [...$basic, ...$delete, ...$restore, ...$forceDelete, ...$reorder],
            PackagingResource::class            => [...$basic, ...$delete, ...$reorder],
            CurrencyResource::class             => [...$basic, ...$delete],
            UOMCategoryResource::class          => [...$basic, ...$delete],
            ProductResource::class              => [...$basic, ...$delete, ...$restore, ...$forceDelete, ...$reorder],
            AccountOrderResource::class         => [...$basic, ...$delete],
            AccountPurchaseOrderResource::class => [...$basic, ...$delete],
            AccountQuotationResource::class     => [...$basic, ...$delete],
        ],
        'exclude' => [
            OrderResource::class,
        ],
    ],

    'pages' => [
        'exclude' => [
            Orders::class,
            Configurations::class,
            Products::class,
        ],
    ],
];
