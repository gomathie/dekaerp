<?php

namespace Systems365\Inventory\Filament\Clusters\Operations\Resources\OperationResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRelatedRecords;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Systems365\Inventory\Enums\LocationType;
use Systems365\Inventory\Enums\MoveState;
use Systems365\Inventory\Enums\ProductTracking;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\OperationResource;
use Systems365\Inventory\Models\MoveLine;
use Systems365\Support\Traits\HasRecordNavigationTabs;

class ManageMoves extends ManageRelatedRecords
{
    use HasRecordNavigationTabs;

    protected static string $resource = OperationResource::class;

    protected static string $relationship = 'moveLines';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrows-right-left';

    public static function getNavigationLabel(): string
    {
        return __('inventories::filament/clusters/operations/resources/operation/pages/manage-moves.title');
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('product.name')
                    ->label(__('inventories::filament/clusters/operations/resources/operation/pages/manage-moves.table.columns.product'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('scheduled_at')
                    ->label(__('inventories::filament/clusters/operations/resources/operation/pages/manage-moves.table.columns.date'))
                    ->visibleFrom('md')
                    ->sortable()
                    ->dateTime(),
                TextColumn::make('reference')
                    ->label(__('inventories::filament/clusters/operations/resources/operation/pages/manage-moves.table.columns.reference'))
                    ->visibleFrom('lg')
                    ->searchable(['inventories_moves.reference'])
                    ->sortable(),
                TextColumn::make('lot.name')
                    ->label(__('inventories::filament/clusters/operations/resources/operation/pages/manage-moves.table.columns.lot'))
                    ->visibleFrom('md')
                    ->sortable()
                    ->placeholder('—')
                    ->visible(OperationResource::getTraceabilitySettings()->enable_lots_serial_numbers && $this->getOwnerRecord()->tracking != ProductTracking::QTY),
                TextColumn::make('resultPackage.name')
                    ->label(__('inventories::filament/clusters/operations/resources/operation/pages/manage-moves.table.columns.package'))
                    ->visibleFrom('lg')
                    ->sortable()
                    ->placeholder('—')
                    ->visible(OperationResource::getOperationSettings()->enable_packages),
                TextColumn::make('sourceLocation.full_name')
                    ->label(__('inventories::filament/clusters/operations/resources/operation/pages/manage-moves.table.columns.source-location'))
                    ->visibleFrom('lg')
                    ->visible(OperationResource::getWarehouseSettings()->enable_locations),
                TextColumn::make('destinationLocation.full_name')
                    ->label(__('inventories::filament/clusters/operations/resources/operation/pages/manage-moves.table.columns.destination-location'))
                    ->visibleFrom('lg')
                    ->visible(OperationResource::getWarehouseSettings()->enable_locations),
                TextColumn::make('uom_qty')
                    ->label(__('inventories::filament/clusters/operations/resources/operation/pages/manage-moves.table.columns.quantity'))
                    ->sortable()
                    ->color(fn ($record) => $record->destinationLocation->type == LocationType::INTERNAL ? 'success' : 'danger'),
                TextColumn::make('uom.name')
                    ->label(__('inventories::filament/clusters/operations/resources/operation/pages/manage-moves.table.columns.unit'))
                    ->visible(OperationResource::getProductSettings()->enable_uom),
                TextColumn::make('state')
                    ->label(__('inventories::filament/clusters/operations/resources/operation/pages/manage-moves.table.columns.state'))
                    ->sortable()
                    ->badge()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('creator.name')
                    ->label(__('inventories::filament/clusters/operations/resources/operation/pages/manage-moves.table.columns.done-by'))
                    ->visibleFrom('lg')
                    ->sortable(),
            ])
            ->recordActions([
                DeleteAction::make()
                    ->hidden(fn (MoveLine $record): bool => $record->state == MoveState::DONE)
                    ->successNotification(
                        Notification::make()
                            ->success()
                            ->title(__('inventories::filament/clusters/operations/resources/operation/pages/manage-moves.table.actions.delete.notification.title'))
                            ->body(__('inventories::filament/clusters/operations/resources/operation/pages/manage-moves.table.actions.delete.notification.body')),
                    ),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
