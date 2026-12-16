<?php

namespace Systems365\Invoice\Filament\Clusters\Configuration\Resources;

use Systems365\Invoice\Filament\Clusters\Configuration;
use Systems365\Invoice\Filament\Clusters\Configuration\Resources\PriceListResource\Pages\CreatePriceList;
use Systems365\Invoice\Filament\Clusters\Configuration\Resources\PriceListResource\Pages\EditPriceList;
use Systems365\Invoice\Filament\Clusters\Configuration\Resources\PriceListResource\Pages\ListPriceLists;
use Systems365\Invoice\Filament\Clusters\Configuration\Resources\PriceListResource\Pages\ViewPriceList;
use Systems365\Product\Filament\Resources\PriceListResource as BasePriceListResource;

class PriceListResource extends BasePriceListResource
{
    protected static bool $shouldRegisterNavigation = true;

    protected static ?int $navigationSort = 8;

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
