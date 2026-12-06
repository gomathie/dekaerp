<?php

namespace Systems365\Accounting\Filament\Clusters\Configuration\Resources\CashRoundingResource\Pages;

use Systems365\Account\Filament\Resources\CashRoundingResource\Pages\EditCashRounding as BaseEditCashRounding;
use Systems365\Accounting\Filament\Clusters\Configuration\Resources\CashRoundingResource;

class EditCashRounding extends BaseEditCashRounding
{
    protected static string $resource = CashRoundingResource::class;
}
