<?php

namespace Systems365\Manufacturing\Filament\Clusters\Products\Resources\LotResource\Pages;

use Systems365\Inventory\Filament\Clusters\Products\Resources\LotResource\Pages\ManageQuantities as BaseManageQuantities;
use Systems365\Manufacturing\Filament\Clusters\Products\Resources\LotResource;

class ManageQuantities extends BaseManageQuantities
{
    protected static string $resource = LotResource::class;
}
