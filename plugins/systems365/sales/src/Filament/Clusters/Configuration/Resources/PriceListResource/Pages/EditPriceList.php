<?php

namespace Systems365\Sale\Filament\Clusters\Configuration\Resources\PriceListResource\Pages;

use Systems365\Invoice\Filament\Clusters\Configuration\Resources\PriceListResource\Pages\EditPriceList as BaseEditPriceList;
use Systems365\Sale\Filament\Clusters\Configuration\Resources\PriceListResource;

class EditPriceList extends BaseEditPriceList
{
    protected static string $resource = PriceListResource::class;
}
