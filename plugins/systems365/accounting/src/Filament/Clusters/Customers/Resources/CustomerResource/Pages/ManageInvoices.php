<?php

namespace Systems365\Accounting\Filament\Clusters\Customers\Resources\CustomerResource\Pages;

use Systems365\Accounting\Filament\Clusters\Customers\Resources\CustomerResource;
use Systems365\Invoice\Filament\Clusters\Customers\Resources\CustomerResource\Pages\ManageInvoices as BaseManageInvoices;

/** The customer invoices tab on the Accounting customer screen (user, 2026-11-22). */
class ManageInvoices extends BaseManageInvoices
{
    protected static string $resource = CustomerResource::class;
}
