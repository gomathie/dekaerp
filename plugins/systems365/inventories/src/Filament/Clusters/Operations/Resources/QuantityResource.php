<?php

namespace Systems365\Inventory\Filament\Clusters\Operations\Resources;

use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Systems365\Inventory\Filament\Clusters\Operations;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\QuantityResource\Pages\ManageQuantities;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\QuantityResource\Schemas\QuantityForm;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\QuantityResource\Tables\QuantitiesTable;
use Systems365\Inventory\Models\ProductQuantity;
use Systems365\Inventory\Settings\OperationSettings;
use Systems365\Inventory\Settings\TraceabilitySettings;
use Systems365\Inventory\Settings\WarehouseSettings;
use Systems365\Product\Settings\ProductSettings;

class QuantityResource extends Resource
{
    protected static ?string $model = ProductQuantity::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrows-up-down';

    protected static ?int $navigationSort = 4;

    protected static ?string $cluster = Operations::class;

    public static function getNavigationLabel(): string
    {
        return __('inventories::filament/clusters/operations/resources/quantity.navigation.title');
    }

    public static function getNavigationGroup(): string
    {
        return __('inventories::filament/clusters/operations/resources/quantity.navigation.group');
    }

    public static function form(Schema $schema): Schema
    {
        return QuantityForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return QuantitiesTable::configure($table);
    }

    public static function getOperationSettings(): OperationSettings
    {
        return settings(OperationSettings::class);
    }

    public static function getProductSettings(): ProductSettings
    {
        return settings(ProductSettings::class);
    }

    public static function getTraceabilitySettings(): TraceabilitySettings
    {
        return settings(TraceabilitySettings::class);
    }

    public static function getWarehouseSettings(): WarehouseSettings
    {
        return settings(WarehouseSettings::class);
    }

    public static function getPages(): array
    {
        return [
            'index'  => ManageQuantities::route('/'),
        ];
    }
}
