<?php

namespace Systems365\Sale\Filament\Clusters\Configuration\Resources\PriceListResource\Pages;

use Systems365\Invoice\Filament\Clusters\Configuration\Resources\PriceListResource\Pages\ViewPriceList as BaseViewPriceList;
use Systems365\Sale\Filament\Clusters\Configuration\Resources\PriceListResource;

class ViewPriceList extends BaseViewPriceList
{
    protected static string $resource = PriceListResource::class;
}
