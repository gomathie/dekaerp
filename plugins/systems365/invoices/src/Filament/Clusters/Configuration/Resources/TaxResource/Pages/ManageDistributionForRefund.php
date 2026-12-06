<?php

namespace Systems365\Invoice\Filament\Clusters\Configuration\Resources\TaxResource\Pages;

use Systems365\Account\Filament\Resources\TaxResource\Pages\ManageDistributionForRefund as BaseManageDistributionForRefund;
use Systems365\Invoice\Filament\Clusters\Configuration\Resources\TaxResource;

class ManageDistributionForRefund extends BaseManageDistributionForRefund
{
    protected static string $resource = TaxResource::class;
}
