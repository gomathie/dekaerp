<?php

use Systems365\Account\Filament\Resources\AccountResource;
use Systems365\Account\Filament\Resources\AccountTagResource;
use Systems365\Account\Filament\Resources\BankAccountResource;
use Systems365\Account\Filament\Resources\BillResource;
use Systems365\Account\Filament\Resources\CashRoundingResource;
use Systems365\Account\Filament\Resources\CreditNoteResource;
use Systems365\Account\Filament\Resources\CustomerResource;
use Systems365\Account\Filament\Resources\FiscalPositionResource;
use Systems365\Account\Filament\Resources\IncotermResource;
use Systems365\Account\Filament\Resources\InvoiceResource;
use Systems365\Account\Filament\Resources\JournalResource;
use Systems365\Account\Filament\Resources\PartnerResource;
use Systems365\Account\Filament\Resources\PaymentResource;
use Systems365\Account\Filament\Resources\PaymentTermResource;
use Systems365\Account\Filament\Resources\ProductCategoryResource;
use Systems365\Account\Filament\Resources\ProductResource;
use Systems365\Account\Filament\Resources\RefundResource;
use Systems365\Account\Filament\Resources\TaxGroupResource;
use Systems365\Account\Filament\Resources\TaxResource;
use Systems365\Account\Filament\Resources\VendorResource;

$basic = ['view_any', 'view', 'create', 'update'];
$delete = ['delete', 'delete_any'];
$forceDelete = ['force_delete', 'force_delete_any'];
$restore = ['restore', 'restore_any'];
$reorder = ['reorder'];

return [
    'resources' => [
        'manage' => [
            AccountResource::class         => [...$basic, ...$delete],
            AccountTagResource::class      => [...$basic, ...$delete],
            BankAccountResource::class     => [...$basic, ...$delete, ...$restore, ...$forceDelete],
            BillResource::class            => [...$basic, ...$delete, ...$reorder],
            CashRoundingResource::class    => [...$basic, ...$delete],
            CreditNoteResource::class      => [...$basic, ...$delete, ...$reorder],
            CustomerResource::class        => [...$basic, ...$delete, ...$restore, ...$forceDelete],
            FiscalPositionResource::class  => [...$basic, ...$delete, ...$reorder],
            IncotermResource::class        => [...$basic, ...$delete, ...$restore, ...$forceDelete],
            InvoiceResource::class         => [...$basic, ...$delete, ...$reorder],
            JournalResource::class         => [...$basic, ...$delete, ...$reorder],
            PartnerResource::class         => [...$basic, ...$delete, ...$restore, ...$forceDelete],
            PaymentResource::class         => [...$basic, ...$delete, 'verify_mobile_money'],
            PaymentTermResource::class     => [...$basic, ...$delete, ...$reorder],
            ProductCategoryResource::class => [...$basic, ...$delete],
            ProductResource::class         => [...$basic, ...$delete, ...$restore, ...$forceDelete, ...$reorder],
            RefundResource::class          => [...$basic, ...$delete, ...$reorder],
            TaxGroupResource::class        => [...$basic, ...$delete, ...$reorder],
            TaxResource::class             => [...$basic, ...$delete, ...$reorder],
            VendorResource::class          => [...$basic, ...$delete, ...$restore, ...$forceDelete],
        ],
        'exclude' => [],
    ],
];
