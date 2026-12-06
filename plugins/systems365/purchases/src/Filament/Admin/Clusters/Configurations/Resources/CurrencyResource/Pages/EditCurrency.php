<?php

namespace Systems365\Purchase\Filament\Admin\Clusters\Configurations\Resources\CurrencyResource\Pages;

use Systems365\Purchase\Filament\Admin\Clusters\Configurations\Resources\CurrencyResource;
use Systems365\Support\Filament\Resources\CurrencyResource\Pages\EditCurrency as BaseEditCurrency;

class EditCurrency extends BaseEditCurrency
{
    protected static string $resource = CurrencyResource::class;
}
