<?php

namespace Systems365\Invoice\Filament\Clusters\Configuration\Resources\PriceListResource\Pages;

use Systems365\Invoice\Filament\Clusters\Configuration\Resources\PriceListResource;
use Systems365\Product\Filament\Resources\PriceListResource\Pages\EditPriceList as BaseEditPriceList;

class EditPriceList extends BaseEditPriceList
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
