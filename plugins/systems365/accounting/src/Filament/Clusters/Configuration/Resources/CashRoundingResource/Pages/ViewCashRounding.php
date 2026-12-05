<?php

namespace Systems365\Accounting\Filament\Clusters\Configuration\Resources\CashRoundingResource\Pages;

use Systems365\Account\Filament\Resources\CashRoundingResource\Pages\ViewCashRounding as BaseViewCashRounding;
use Systems365\Accounting\Filament\Clusters\Configuration\Resources\CashRoundingResource;

class ViewCashRounding extends BaseViewCashRounding
{
    protected static string $resource = CashRoundingResource::class;
}
