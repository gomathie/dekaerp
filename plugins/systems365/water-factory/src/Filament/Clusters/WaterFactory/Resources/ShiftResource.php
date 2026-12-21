<?php

namespace Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources;

use Filament\Resources\Pages\Page;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources\ShiftResource\Pages\CreateShift;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources\ShiftResource\Pages\EditShift;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources\ShiftResource\Pages\ListShifts;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources\ShiftResource\Pages\ViewShift;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources\ShiftResource\RelationManagers\BaggerLinesRelationManager;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources\ShiftResource\Schemas\ShiftForm;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources\ShiftResource\Schemas\ShiftInfolist;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources\ShiftResource\Tables\ShiftsTable;
use Systems365\WaterFactory\Models\Shift;

class ShiftResource extends Resource
{
    protected static ?string $model = Shift::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clock';

    protected static ?int $navigationSort = 1;

    protected static ?string $cluster = WaterFactory::class;

    protected static ?string $recordTitleAttribute = 'shift_key';

    protected static ?string $slug = 'shifts';

    public static function getModelLabel(): string
    {
        return __('water-factory::models/shift.title');
    }

    public static function getNavigationLabel(): string
    {
        return __('water-factory::filament/clusters/water-factory/resources/shift.navigation.title');
    }

    public static function form(Schema $schema): Schema
    {
        return ShiftForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return ShiftInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ShiftsTable::configure($table);
    }

    public static function getRecordSubNavigation(Page $page): array
    {
        return $page->generateNavigationItems([
            ViewShift::class,
            EditShift::class,
        ]);
    }

    public static function getRelations(): array
    {
        return [
            BaggerLinesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index'  => ListShifts::route('/'),
            'create' => CreateShift::route('/create'),
            'view'   => ViewShift::route('/{record}'),
            'edit'   => EditShift::route('/{record}/edit'),
        ];
    }
}
