<?php

namespace Systems365\Accounting\Filament\Clusters\Configuration\Resources\CashRoundingResource\Pages;

use Systems365\Account\Filament\Resources\CashRoundingResource\Pages\CreateCashRounding as BaseCreateCashRounding;
use Systems365\Accounting\Filament\Clusters\Configuration\Resources\CashRoundingResource;

class CreateCashRounding extends BaseCreateCashRounding
{
    protected static string $resource = CashRoundingResource::class;
}
