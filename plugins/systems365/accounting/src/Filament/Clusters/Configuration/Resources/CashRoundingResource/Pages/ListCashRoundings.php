<?php

namespace Systems365\Accounting\Filament\Clusters\Configuration\Resources\CashRoundingResource\Pages;

use Systems365\Account\Filament\Resources\CashRoundingResource\Pages\ListCashRoundings as BaseListCashRoundings;
use Systems365\Accounting\Filament\Clusters\Configuration\Resources\CashRoundingResource;

class ListCashRoundings extends BaseListCashRoundings
{
    protected static string $resource = CashRoundingResource::class;
}
