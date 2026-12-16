<?php

namespace Systems365\Invoice\Filament\Clusters\Configuration\Resources\PriceListResource\Pages;

use Systems365\Invoice\Filament\Clusters\Configuration\Resources\PriceListResource;
use Systems365\Product\Filament\Resources\PriceListResource\Pages\CreatePriceList as BaseCreatePriceList;

class CreatePriceList extends BaseCreatePriceList
{
    protected static string $resource = PriceListResource::class;

    public function getSubNavigation(): array
    {
        if (filled($cluster = static::getCluster())) {
            return $this->generateNavigationItems($cluster::getClusteredComponents());
        }

        return [];
    }
}
