<?php

namespace Systems365\Invoice\Filament\Clusters\Configuration\Resources\TaxResource\Pages;

use Systems365\Account\Filament\Resources\TaxResource\Pages\ListTaxes as BaseListTaxes;
use Systems365\Invoice\Filament\Clusters\Configuration\Resources\TaxResource;

class ListTaxes extends BaseListTaxes
{
    protected static string $resource = TaxResource::class;
}
