<?php

namespace Systems365\Accounting\Filament\Clusters\Customers\Resources\CustomerResource\Pages;

use Systems365\Accounting\Filament\Clusters\Customers\Resources\CustomerResource;
use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\VendorResource\Pages\ManageBills as BaseManageBills;

/** The vendor bills tab on the Accounting customer screen (unified contacts, 2026-11-11). */
class ManageBills extends BaseManageBills
{
    protected static string $resource = CustomerResource::class;
}
