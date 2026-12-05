<?php

namespace Systems365\Manufacturing\Filament\Clusters\Products\Resources\LotResource\Pages;

use Systems365\Inventory\Filament\Clusters\Products\Resources\LotResource\Pages\ViewLot as BaseViewLot;
use Systems365\Manufacturing\Filament\Clusters\Products\Resources\LotResource;

class ViewLot extends BaseViewLot
{
    protected static string $resource = LotResource::class;
}
