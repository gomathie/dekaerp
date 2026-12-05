<?php

namespace Systems365\Manufacturing\Filament\Clusters\Products\Resources\LotResource\Pages;

use Systems365\Inventory\Filament\Clusters\Products\Resources\LotResource\Pages\EditLot as BaseEditLot;
use Systems365\Manufacturing\Filament\Clusters\Products\Resources\LotResource;

class EditLot extends BaseEditLot
{
    protected static string $resource = LotResource::class;
}
