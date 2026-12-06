<?php

namespace Systems365\Accounting\Filament\Clusters\Configuration\Resources\TaxResource\Pages;

use Systems365\Account\Filament\Resources\TaxResource\Pages\ViewTax as BaseViewTax;
use Systems365\Accounting\Filament\Clusters\Configuration\Resources\TaxResource;

class ViewTax extends BaseViewTax
{
    protected static string $resource = TaxResource::class;
}
