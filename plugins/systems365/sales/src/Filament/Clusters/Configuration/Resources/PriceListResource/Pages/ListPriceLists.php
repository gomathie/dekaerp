<?php

namespace Systems365\Sale\Filament\Clusters\Configuration\Resources\PriceListResource\Pages;

use Systems365\Invoice\Filament\Clusters\Configuration\Resources\PriceListResource\Pages\ListPriceLists as BaseListPriceLists;
use Systems365\Sale\Filament\Clusters\Configuration\Resources\PriceListResource;

class ListPriceLists extends BaseListPriceLists
{
    protected static string $resource = PriceListResource::class;
}
