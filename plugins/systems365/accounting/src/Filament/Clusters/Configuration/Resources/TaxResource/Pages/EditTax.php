<?php

namespace Systems365\Accounting\Filament\Clusters\Configuration\Resources\TaxResource\Pages;

use Systems365\Account\Filament\Resources\TaxResource\Pages\EditTax as BaseEditTax;
use Systems365\Accounting\Filament\Clusters\Configuration\Resources\TaxResource;

class EditTax extends BaseEditTax
{
    protected static string $resource = TaxResource::class;
}
