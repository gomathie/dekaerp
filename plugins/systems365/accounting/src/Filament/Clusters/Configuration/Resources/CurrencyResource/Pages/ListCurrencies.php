<?php

namespace Systems365\Accounting\Filament\Clusters\Configuration\Resources\CurrencyResource\Pages;

use Systems365\Accounting\Filament\Clusters\Configuration\Resources\CurrencyResource;
use Systems365\Support\Filament\Resources\CurrencyResource\Pages\ListCurrencies as BaseListCurrencies;

class ListCurrencies extends BaseListCurrencies
{
    protected static string $resource = CurrencyResource::class;
}
