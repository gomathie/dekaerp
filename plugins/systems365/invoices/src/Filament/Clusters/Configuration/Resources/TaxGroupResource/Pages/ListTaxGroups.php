<?php

namespace Systems365\Invoice\Filament\Clusters\Configuration\Resources\TaxGroupResource\Pages;

use Systems365\Account\Filament\Resources\TaxGroupResource\Pages\ListTaxGroups as BaseListTaxGroups;
use Systems365\Invoice\Filament\Clusters\Configuration\Resources\TaxGroupResource;

class ListTaxGroups extends BaseListTaxGroups
{
    protected static string $resource = TaxGroupResource::class;
}
