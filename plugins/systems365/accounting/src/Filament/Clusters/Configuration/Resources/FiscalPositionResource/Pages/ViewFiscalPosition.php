<?php

namespace Systems365\Accounting\Filament\Clusters\Configuration\Resources\FiscalPositionResource\Pages;

use Systems365\Account\Filament\Resources\FiscalPositionResource\Pages\ViewFiscalPosition as BaseViewFiscalPosition;
use Systems365\Accounting\Filament\Clusters\Configuration\Resources\FiscalPositionResource;

class ViewFiscalPosition extends BaseViewFiscalPosition
{
    protected static string $resource = FiscalPositionResource::class;
}
