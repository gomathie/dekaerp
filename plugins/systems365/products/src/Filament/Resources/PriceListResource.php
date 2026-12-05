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
use Systems365\Product\Filament\Resources\PriceListResource\Tables\PriceListsTable;
use Systems365\Product\Models\PriceList;

class PriceListResource extends Resource
{
    protected static ?string $model = PriceList::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-list-bullet';

    public static function getNavigationLabel(): string
    {
        return 'Price Lists';
    }

    public static function form(Schema $schema): Schema
    {
        return PriceListForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PriceListsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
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
