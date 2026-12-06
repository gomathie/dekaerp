<?php

namespace Systems365\Accounting\Filament\Clusters\Configuration\Resources\FiscalPositionResource\Pages;

use Systems365\Account\Filament\Resources\FiscalPositionResource\Pages\ListFiscalPositions as BaseListFiscalPositions;
use Systems365\Accounting\Filament\Clusters\Configuration\Resources\FiscalPositionResource;

class ListFiscalPositions extends BaseListFiscalPositions
{
    protected static string $resource = FiscalPositionResource::class;
}
