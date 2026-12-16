<?php

namespace Systems365\Sale\Filament\Clusters\Configuration\Resources;

use Systems365\Invoice\Filament\Clusters\Configuration\Resources\PriceListResource as BasePriceListResource;
use Systems365\Sale\Filament\Clusters\Configuration;
use Systems365\Sale\Filament\Clusters\Configuration\Resources\PriceListResource\Pages\CreatePriceList;
use Systems365\Sale\Filament\Clusters\Configuration\Resources\PriceListResource\Pages\EditPriceList;
use Systems365\Sale\Filament\Clusters\Configuration\Resources\PriceListResource\Pages\ListPriceLists;
use Systems365\Sale\Filament\Clusters\Configuration\Resources\PriceListResource\Pages\ViewPriceList;

class PriceListResource extends BasePriceListResource
{
    protected static ?string $cluster = Configuration::class;

    public static function getPages(): array
    {
        return [
            'index'  => ListPriceLists::route('/'),
            'create' => CreatePriceList::route('/create'),
            'view'   => ViewPriceList::route('/{record}'),
            'edit'   => EditPriceList::route('/{record}/edit'),
        ];
    }
}
