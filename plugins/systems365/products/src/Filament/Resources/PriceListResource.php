<?php

namespace Systems365\Product\Filament\Resources;

use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Systems365\Product\Filament\Resources\PriceListResource\Pages\CreatePriceList;
use Systems365\Product\Filament\Resources\PriceListResource\Pages\EditPriceList;
use Systems365\Product\Filament\Resources\PriceListResource\Pages\ListPriceLists;
use Systems365\Product\Filament\Resources\PriceListResource\Pages\ViewPriceList;
use Systems365\Product\Filament\Resources\PriceListResource\Schemas\PriceListForm;
use Systems365\Product\Filament\Resources\PriceListResource\Schemas\PriceListInfolist;
use Systems365\Product\Filament\Resources\PriceListResource\Tables\PriceListsTable;
use Systems365\Product\Models\PriceList;
use Systems365\Support\Enums\NavigationGroup;

class PriceListResource extends Resource
{
    protected static ?string $model = PriceList::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-list-bullet';

    protected static ?int $navigationSort = 40;

    // Sales and Invoices show the menu under their own Configuration
    // clusters. The base resource stays registered so those pages can
    // reuse it, and so a direct URL still opens with the Products grant.
    protected static bool $shouldRegisterNavigation = false;

    public static function getNavigationGroup(): ?string
    {
        return NavigationGroup::Sale->getLabel();
    }

    public static function getNavigationLabel(): string
    {
        return __('products::filament/resources/price-list.navigation');
    }

    public static function getModelLabel(): string
    {
        return __('products::filament/resources/price-list.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('products::filament/resources/price-list.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return PriceListForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PriceListsTable::configure($table);
    }

    public static function infolist(Schema $schema): Schema
    {
        return PriceListInfolist::configure($schema);
    }

    public static function getRelations(): array
    {
        return [];
    }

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
