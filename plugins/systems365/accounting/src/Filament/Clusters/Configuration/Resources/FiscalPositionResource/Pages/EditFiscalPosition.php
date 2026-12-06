<?php

namespace Systems365\Accounting\Filament\Clusters\Configuration\Resources\FiscalPositionResource\Pages;

use Systems365\Account\Filament\Resources\FiscalPositionResource\Pages\EditFiscalPosition as BaseEditFiscalPosition;
use Systems365\Accounting\Filament\Clusters\Configuration\Resources\FiscalPositionResource;

class EditFiscalPosition extends BaseEditFiscalPosition
{
    protected static string $resource = FiscalPositionResource::class;
}
