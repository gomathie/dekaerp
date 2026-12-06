<?php

namespace Systems365\Inventory\Filament\Clusters\Operations\Resources;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Systems365\Inventory\Filament\Clusters\Operations;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\PickBatchResource\Pages\CreatePickBatch;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\PickBatchResource\Pages\EditPickBatch;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\PickBatchResource\Pages\ListPickBatches;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\PickBatchResource\Pages\ViewPickBatch;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\PickBatchResource\Schemas\PickBatchForm;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\PickBatchResource\Schemas\PickBatchInfolist;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\PickBatchResource\Tables\PickBatchesTable;
use Systems365\Inventory\Models\PickBatch;

class PickBatchResource extends Resource
{
    protected static ?string $model = PickBatch::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-queue-list';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 7;

    protected static ?string $cluster = Operations::class;

    public static function getModelLabel(): string
    {
        return __('inventories::filament/clusters/operations/resources/pick-batch.navigation.title');
    }

    public static function getNavigationLabel(): string
    {
        return __('inventories::filament/clusters/operations/resources/pick-batch.navigation.title');
    }

    public static function getNavigationGroup(): string
    {
        return __('inventories::filament/clusters/operations/resources/delivery.navigation.group');
    }

    public static function form(Schema $schema): Schema
    {
        return PickBatchForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return PickBatchInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PickBatchesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index'  => ListPickBatches::route('/'),
            'create' => CreatePickBatch::route('/create'),
            'view'   => ViewPickBatch::route('/{record}'),
            'edit'   => EditPickBatch::route('/{record}/edit'),
        ];
    }
}
