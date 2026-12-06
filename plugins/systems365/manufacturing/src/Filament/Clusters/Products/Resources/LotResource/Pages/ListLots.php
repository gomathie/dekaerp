<?php

namespace Systems365\Manufacturing\Filament\Clusters\Products\Resources\LotResource\Pages;

use Systems365\Inventory\Filament\Clusters\Products\Resources\LotResource\Pages\ListLots as BaseListLots;
use Systems365\Manufacturing\Filament\Clusters\Products\Resources\LotResource;

class ListLots extends BaseListLots
{
    protected static string $resource = LotResource::class;
}
