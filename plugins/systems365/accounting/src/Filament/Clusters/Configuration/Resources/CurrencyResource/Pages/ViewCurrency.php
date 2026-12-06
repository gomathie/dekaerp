<?php

namespace Systems365\Accounting\Filament\Clusters\Configuration\Resources\CurrencyResource\Pages;

use Systems365\Accounting\Filament\Clusters\Configuration\Resources\CurrencyResource;
use Systems365\Support\Filament\Resources\CurrencyResource\Pages\ViewCurrency as BaseViewCurrency;

class ViewCurrency extends BaseViewCurrency
{
    protected static string $resource = CurrencyResource::class;
}
