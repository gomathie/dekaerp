<?php

namespace Systems365\Inventory\Filament\Clusters\Reporting\Resources;

use Filament\Resources\Resource;
use Filament\Tables\Table;
use Systems365\Inventory\Filament\Clusters\Reporting;
use Systems365\Inventory\Filament\Clusters\Reporting\Resources\MoveResource\Pages\ManageMoves;
use Systems365\Inventory\Filament\Clusters\Reporting\Resources\MoveResource\Tables\MovesTable;
use Systems365\Inventory\Models\MoveLine;
use Systems365\Inventory\Settings\OperationSettings;
use Systems365\Inventory\Settings\TraceabilitySettings;
use Systems365\Inventory\Settings\WarehouseSettings;
use Systems365\Product\Settings\ProductSettings;

class MoveResource extends Resource
{
    protected static ?string $model = MoveLine::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrows-right-left';

    protected static ?int $navigationSort = 2;

    protected static ?string $cluster = Reporting::class;

    public static function getNavigationLabel(): string
    {
        return __('inventories::filament/clusters/reporting.moves.navigation.title');
    }

    public static function table(Table $table): Table
    {
        return MovesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageMoves::route('/'),
        ];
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
}
