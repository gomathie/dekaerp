<?php

namespace Systems365\Sale\Filament\Clusters\Orders\Resources\CustomerResource\Pages;

use Systems365\Purchase\Filament\Admin\Clusters\Orders\Resources\VendorResource\Pages\ManageBills as BaseManageBills;
use Systems365\Sale\Filament\Clusters\Orders\Resources\CustomerResource;

/** The vendor bills tab on the Sales customer screen (unified contacts, 2026-11-11). */
class ManageBills extends BaseManageBills
{
    protected static string $resource = CustomerResource::class;
}
