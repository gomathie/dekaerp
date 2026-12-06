<?php

namespace Systems365\Inventory\Filament\Clusters\Operations\Resources;

use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Systems365\Inventory\Filament\Clusters\Operations;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\StockCountResource\Pages\CreateStockCount;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\StockCountResource\Pages\ListStockCounts;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\StockCountResource\Pages\ViewStockCount;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\StockCountResource\RelationManagers\LinesRelationManager;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\StockCountResource\Schemas\StockCountForm;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\StockCountResource\Schemas\StockCountInfolist;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\StockCountResource\Tables\StockCountsTable;
use Systems365\Inventory\Models\StockCount;

/**
 * Stock counts (I5, user decisions 2026-12-02). Every state change goes
 * through Inventory\Services\StockCounts; this resource only shows them.
 */
class StockCountResource extends Resource
{
    public const LANG = 'inventories::filament/clusters/operations/resources/stock-count';

    protected static ?string $model = StockCount::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static ?int $navigationSort = 6;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $cluster = Operations::class;

    public static function getNavigationLabel(): string
    {
        return __(self::LANG.'.navigation.title');
    }

    public static function getModelLabel(): string
    {
        return __(self::LANG.'.navigation.single');
    }

    public static function getPluralModelLabel(): string
    {
        return __(self::LANG.'.navigation.title');
    }

    public static function getNavigationGroup(): string
    {
        // The same group as Scraps, in every language.
        return __('inventories::filament/clusters/operations/resources/scrap.navigation.group');
    }

    public static function form(Schema $schema): Schema
    {
        return StockCountForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return StockCountInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return StockCountsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            LinesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index'  => ListStockCounts::route('/'),
            'create' => CreateStockCount::route('/create'),
            'view'   => ViewStockCount::route('/{record}'),
        ];
    }
}
