<?php

namespace Systems365\Inventory\Filament\Clusters\Operations\Resources\StockCountResource\Tables;

use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Systems365\Inventory\Enums\StockCountState;
use Systems365\Inventory\Filament\Clusters\Operations\Resources\StockCountResource;

class StockCountsTable
{
    public static function configure(Table $table): Table
    {
        $lang = StockCountResource::LANG.'.table';

        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__($lang.'.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('location.full_name')
                    ->label(__($lang.'.location'))
                    ->searchable(),
                TextColumn::make('counter.name')
                    ->label(__($lang.'.counter'))
                    ->placeholder('—'),
                TextColumn::make('scheduled_at')
                    ->label(__($lang.'.scheduled-at'))
                    ->date()
                    ->sortable(),
                TextColumn::make('lines_count')
                    ->label(__($lang.'.lines'))
                    ->counts('lines')
                    ->numeric(),
                TextColumn::make('state')
                    ->label(__($lang.'.state'))
                    ->badge()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('state')
                    ->label(__($lang.'.state'))
                    ->options(StockCountState::options()),
            ])
            ->recordActions([
                ViewAction::make(),
            ])
            ->defaultSort('id', 'desc');
    }
}
