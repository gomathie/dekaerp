<?php

namespace Systems365\Fleet\Filament\Clusters\Fleet\Resources;

use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Systems365\Fleet\Filament\Clusters\Fleet;
use Systems365\Fleet\Filament\Clusters\Fleet\Resources\FuelEntryResource\Pages\ManageFuelEntries;
use Systems365\Fleet\Filament\Clusters\Fleet\Resources\FuelEntryResource\Schemas\FuelEntryForm;
use Systems365\Fleet\Filament\Clusters\Fleet\Resources\FuelEntryResource\Tables\FuelEntriesTable;
use Systems365\Fleet\Models\FuelEntry;

/**
 * Fuel log (Logistics plan WP-15): litres, cost, odometer and receipt per fill-up,
 * with the CO2 it gives off (O14).
 */
class FuelEntryResource extends Resource
{
    protected static ?string $model = FuelEntry::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-beaker';

    protected static ?int $navigationSort = 5;

    protected static ?string $cluster = Fleet::class;

    public static function getModelLabel(): string
    {
        return __('fleet::records.models.fuel-entry');
    }

    public static function getNavigationLabel(): string
    {
        return __('fleet::records.navigation.fuel');
    }

    public static function form(Schema $schema): Schema
    {
        return FuelEntryForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FuelEntriesTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['vehicle:id,registration_no,name', 'driver:id,name', 'currency:id,name,symbol', 'company:id,name']);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageFuelEntries::route('/'),
        ];
    }
}
