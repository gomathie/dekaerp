<?php

namespace Systems365\Invoice\Filament\Clusters\Configuration\Resources\TaxResource\Pages;

use Systems365\Account\Filament\Resources\TaxResource\Pages\ManageDistributionForInvoice as BaseManageDistributionForInvoice;
use Systems365\Invoice\Filament\Clusters\Configuration\Resources\TaxResource;

class ManageDistributionForInvoice extends BaseManageDistributionForInvoice
{
    protected static string $resource = TaxResource::class;
}
