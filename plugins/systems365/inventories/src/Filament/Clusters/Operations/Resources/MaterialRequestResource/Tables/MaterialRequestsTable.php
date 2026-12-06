<?php

namespace Systems365\Inventory\Filament\Clusters\Operations\Resources\MaterialRequestResource\Tables;

use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Systems365\Inventory\Enums\MaterialRequestState;
use Systems365\Support\Filament\CompanyMembers;

class MaterialRequestsTable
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
                    ->label(__('inventories::filament/clusters/operations/resources/material-request.form.warehouse')),
                TextColumn::make('location.name')
                    ->label(__('inventories::filament/clusters/operations/resources/material-request.form.location')),
                TextColumn::make('requester.name')
                    ->label(__('inventories::filament/clusters/operations/resources/material-request.infolist.requester')),
                TextColumn::make('needed_on')
                    ->date()
                    ->label(__('inventories::filament/clusters/operations/resources/material-request.form.needed-on'))
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('state')
                    ->options(collect(MaterialRequestState::cases())->mapWithKeys(
                        fn (MaterialRequestState $state): array => [$state->value => $state->getLabel()],
                    )),
                SelectFilter::make('warehouse_id')
                    ->relationship('warehouse', 'name')
                    ->label(__('inventories::filament/clusters/operations/resources/material-request.form.warehouse')),
                SelectFilter::make('location_id')
                    ->relationship('location', 'name')
                    ->label(__('inventories::filament/clusters/operations/resources/material-request.form.location')),
                SelectFilter::make('requested_by')
                    ->options(fn (): array => CompanyMembers::options())
                    ->label(__('inventories::filament/clusters/operations/resources/material-request.infolist.requester')),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }
}
