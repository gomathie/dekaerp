<?php

namespace Systems365\Manufacturing\Filament\Clusters\Products\Resources\LotResource\Pages;

use Filament\Pages\Enums\SubNavigationPosition;
use Systems365\Inventory\Filament\Clusters\Products\Resources\LotResource\Pages\CreateLot as BaseCreateLot;
use Systems365\Manufacturing\Filament\Clusters\Products\Resources\LotResource;

class CreateLot extends BaseCreateLot
{
    protected static string $resource = LotResource::class;

    public static function getSubNavigationPosition(): SubNavigationPosition
    {
        return SubNavigationPosition::Start;
    }
}
