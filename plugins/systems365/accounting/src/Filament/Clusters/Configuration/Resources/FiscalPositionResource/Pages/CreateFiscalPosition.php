<?php

namespace Systems365\Accounting\Filament\Clusters\Configuration\Resources\FiscalPositionResource\Pages;

use Systems365\Account\Filament\Resources\FiscalPositionResource\Pages\CreateFiscalPosition as BaseCreateFiscalPosition;
use Systems365\Accounting\Filament\Clusters\Configuration\Resources\FiscalPositionResource;

class CreateFiscalPosition extends BaseCreateFiscalPosition
{
    protected static string $resource = FiscalPositionResource::class;
}
