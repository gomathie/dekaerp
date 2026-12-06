<?php

namespace Systems365\Accounting\Filament\Clusters\Configuration\Resources\TaxResource\Pages;

use Systems365\Account\Filament\Resources\TaxResource\Pages\ListTaxes as BaseListTaxes;
use Systems365\Accounting\Filament\Clusters\Configuration\Resources\TaxResource;

class ListTaxes extends BaseListTaxes
{
    protected static string $resource = TaxResource::class;
}
