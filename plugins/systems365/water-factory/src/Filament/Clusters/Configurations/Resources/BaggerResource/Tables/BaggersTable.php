<?php

namespace Systems365\WaterFactory\Filament\Clusters\Configurations\Resources\BaggerResource\Tables;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Systems365\WaterFactory\Filament\Clusters\Configurations\Resources\BaggerResource;

class BaggersTable
{
    public static function configure(Table $table): Table
    {
        $lang = BaggerResource::$lang.'.table';

        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__($lang.'.columns.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('phone')
                    ->label(__($lang.'.columns.phone'))
                    ->visibleFrom('sm'),
                TextColumn::make('pay_basis')
                    ->label(__($lang.'.columns.pay-basis'))
                    ->badge(),
                TextColumn::make('rate_per_bag')
                    ->label(__($lang.'.columns.rate-per-bag'))
                    ->numeric(decimalPlaces: 4)
                    ->placeholder('—'),
            ])
            ->filters([
                TrashedFilter::make(),
            ])
            ->defaultSort('name')
            ->recordActions([
                EditAction::make(),
                // Removing keeps the bagger for past register lines (D-GF-2).
                DeleteAction::make()
                    ->label(__($lang.'.actions.remove')),
                RestoreAction::make(),
            ]);
    }
}
