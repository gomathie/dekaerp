<?php

namespace Systems365\Inventory\Filament\Clusters\Operations\Resources\PickBatchResource\Tables;

use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Systems365\Inventory\Enums\PickBatchState;
use Systems365\Support\Filament\CompanyMembers;

class PickBatchesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('state')
                    ->badge()
                    ->sortable(),
                TextColumn::make('warehouse.name')
                    ->label(__('inventories::filament/clusters/operations/resources/pick-batch.form.warehouse')),
                TextColumn::make('picker.name')
                    ->label(__('inventories::filament/clusters/operations/resources/pick-batch.form.picker')),
                TextColumn::make('scheduled_at')
                    ->dateTime()
                    ->label(__('inventories::filament/clusters/operations/resources/pick-batch.form.scheduled-at'))
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('state')
                    ->options(collect(PickBatchState::cases())->mapWithKeys(
                        fn (PickBatchState $state): array => [$state->value => $state->getLabel()],
                    )),
                SelectFilter::make('warehouse_id')
                    ->relationship('warehouse', 'name')
                    ->label(__('inventories::filament/clusters/operations/resources/pick-batch.form.warehouse')),
                SelectFilter::make('user_id')
                    ->options(fn (): array => CompanyMembers::options())
                    ->label(__('inventories::filament/clusters/operations/resources/pick-batch.form.picker')),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }
}
