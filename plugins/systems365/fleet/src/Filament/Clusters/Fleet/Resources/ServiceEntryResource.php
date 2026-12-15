<?php

namespace Systems365\Fleet\Filament\Clusters\Fleet\Resources;

use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Systems365\Fleet\Filament\Clusters\Fleet;
use Systems365\Fleet\Filament\Clusters\Fleet\Resources\ServiceEntryResource\Pages\ManageServiceEntries;
use Systems365\Fleet\Filament\Clusters\Fleet\Resources\ServiceEntryResource\Schemas\ServiceEntryForm;
use Systems365\Fleet\Filament\Clusters\Fleet\Resources\ServiceEntryResource\Tables\ServiceEntriesTable;
use Systems365\Fleet\Models\ServiceEntry;

/**
 * Services log (Logistics plan §6b O2): repairs and maintenance paid per
 * vehicle. Work orders stay in Maintenance.
 */
class ServiceEntryResource extends Resource
{
    protected static ?string $model = ServiceEntry::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-wrench-screwdriver';

    protected static ?int $navigationSort = 6;

    protected static ?string $cluster = Fleet::class;

    public static function getModelLabel(): string
    {
        return __('fleet::records.models.service-entry');
    }

    public static function getNavigationLabel(): string
    {
        return __('fleet::records.navigation.services');
    }

    public static function form(Schema $schema): Schema
    {
        return ServiceEntryForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ServiceEntriesTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['vehicle:id,registration_no,name', 'vendor:id,name', 'currency:id,name,symbol', 'company:id,name']);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageServiceEntries::route('/'),
        ];
    }
}
