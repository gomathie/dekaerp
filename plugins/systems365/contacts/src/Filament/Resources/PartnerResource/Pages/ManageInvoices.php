<?php

namespace Systems365\Contact\Filament\Resources\PartnerResource\Pages;

use Systems365\Contact\Filament\Resources\PartnerResource;
use Systems365\Invoice\Filament\Clusters\Customers\Resources\CustomerResource\Pages\ManageInvoices as BaseManageInvoices;

/** The customer invoices tab on the Contacts screen (user, 2026-11-22). */
class ManageInvoices extends BaseManageInvoices
{
    protected static string $resource = PartnerResource::class;
}
