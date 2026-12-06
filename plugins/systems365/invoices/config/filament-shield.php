<?php

use Systems365\Invoice\Filament\Clusters\Configuration;
use Systems365\Invoice\Filament\Clusters\Configuration\Resources\BankAccountResource;
use Systems365\Invoice\Filament\Clusters\Configuration\Resources\CurrencyResource;
use Systems365\Invoice\Filament\Clusters\Configuration\Resources\IncotermResource;
use Systems365\Invoice\Filament\Clusters\Configuration\Resources\PaymentTermResource;
use Systems365\Invoice\Filament\Clusters\Configuration\Resources\ProductAttributeResource;
use Systems365\Invoice\Filament\Clusters\Configuration\Resources\ProductCategoryResource;
use Systems365\Invoice\Filament\Clusters\Configuration\Resources\TaxGroupResource;
use Systems365\Invoice\Filament\Clusters\Configuration\Resources\TaxResource;
use Systems365\Invoice\Filament\Clusters\Customers;
use Systems365\Invoice\Filament\Clusters\Customers\Resources\CreditNoteResource;
use Systems365\Invoice\Filament\Clusters\Customers\Resources\CustomerResource;
use Systems365\Invoice\Filament\Clusters\Customers\Resources\InvoiceResource;
use Systems365\Invoice\Filament\Clusters\Customers\Resources\PaymentResource;
use Systems365\Invoice\Filament\Clusters\Customers\Resources\ProductResource;
use Systems365\Invoice\Filament\Clusters\Customers\Resources\RecurringInvoiceTemplateResource;
use Systems365\Invoice\Filament\Clusters\Vendors;
use Systems365\Invoice\Filament\Clusters\Vendors\Resources\BillResource;
use Systems365\Invoice\Filament\Clusters\Vendors\Resources\ExpenseResource;
use Systems365\Invoice\Filament\Clusters\Vendors\Resources\PaymentResource as InvoicePaymentResource;
use Systems365\Invoice\Filament\Clusters\Vendors\Resources\ProductResource as InvoiceProductResource;
use Systems365\Invoice\Filament\Clusters\Vendors\Resources\RefundResource;
use Systems365\Invoice\Filament\Clusters\Vendors\Resources\VendorResource;
use Systems365\Invoice\Filament\Pages\Overview;

$basic = ['view_any', 'view', 'create', 'update'];
$delete = ['delete', 'delete_any'];
$forceDelete = ['force_delete', 'force_delete_any'];
$restore = ['restore', 'restore_any'];
$reorder = ['reorder'];

return [
    'resources' => [
        'manage' => [
            CustomerResource::class         => [...$basic, ...$delete, ...$restore, ...$forceDelete],
            PaymentResource::class          => [...$basic, ...$delete],
            CreditNoteResource::class       => [...$basic, ...$delete, ...$reorder],
            InvoiceResource::class          => [...$basic, ...$delete, ...$reorder],
            // A template can be stopped, never deleted: issued-period history must remain auditable.
            RecurringInvoiceTemplateResource::class => [...$basic],
            BillResource::class                     => [...$basic, ...$delete, ...$reorder],
            // No delete_any: each delete reverses a posted entry with a reason.
            ExpenseResource::class          => [...$basic, 'delete'],
            VendorResource::class           => [...$basic, ...$delete, ...$restore, ...$forceDelete],
            RefundResource::class           => [...$basic, ...$delete, ...$reorder],
            BankAccountResource::class      => [...$basic, ...$delete, ...$restore, ...$forceDelete],
            PaymentTermResource::class      => [...$basic, ...$delete, ...$restore, ...$forceDelete, ...$reorder],
            ProductCategoryResource::class  => [...$basic, ...$delete],
            ProductAttributeResource::class => [...$basic, ...$delete, ...$restore, ...$forceDelete, ...$reorder],
            TaxGroupResource::class         => [...$basic, ...$delete, ...$reorder],
            TaxResource::class              => [...$basic, ...$delete, ...$reorder],
            CurrencyResource::class         => [...$basic, ...$delete],
            IncotermResource::class         => [...$basic, ...$delete, ...$restore, ...$forceDelete],
            ProductResource::class          => [...$basic, ...$delete, ...$restore, ...$forceDelete, ...$reorder],
        ],
        'exclude' => [
            InvoiceProductResource::class,
            InvoicePaymentResource::class,
        ],
    ],

    'pages' => [
        'exclude' => [
            Vendors::class,
            Customers::class,
            Configuration::class,
            // No permission of its own: each section's dashboard permission
            // decides what it shows (Overview::canAccess()).
            Overview::class,
        ],
    ],
];
