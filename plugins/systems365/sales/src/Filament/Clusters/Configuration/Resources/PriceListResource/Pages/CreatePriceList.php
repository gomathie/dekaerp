<?php

namespace Systems365\Sale\Filament\Clusters\Configuration\Resources\PriceListResource\Pages;

use Systems365\Invoice\Filament\Clusters\Configuration\Resources\PriceListResource\Pages\CreatePriceList as BaseCreatePriceList;
use Systems365\Sale\Filament\Clusters\Configuration\Resources\PriceListResource;

class CreatePriceList extends BaseCreatePriceList
{
    protected static string $resource = PriceListResource::class;
}
