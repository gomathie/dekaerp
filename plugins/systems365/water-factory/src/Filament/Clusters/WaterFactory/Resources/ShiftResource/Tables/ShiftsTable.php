<?php

namespace Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources\ShiftResource\Tables;

use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Systems365\WaterFactory\Enums\ShiftState;

class ShiftsTable
{
    protected static string $lang = 'water-factory::filament/clusters/water-factory/resources/shift';

    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('produced_on')
                    ->label(__(static::$lang.'.table.columns.produced-on'))
                    ->date()
                    ->sortable(),
                TextColumn::make('shift_name')
                    ->label(__(static::$lang.'.table.columns.shift-name'))
                    ->searchable(),
                TextColumn::make('product.name')
                    ->label(__(static::$lang.'.table.columns.product'))
                    ->placeholder('—'),
                TextColumn::make('good_bags')
                    ->label(__(static::$lang.'.table.columns.good-bags'))
                    ->numeric(0),
                TextColumn::make('lot.name')
                    ->label(__(static::$lang.'.table.columns.lot'))
                    ->placeholder('—'),
                TextColumn::make('state')
                    ->label(__(static::$lang.'.table.columns.state'))
                    ->badge(),
            ])
            ->filters([
                SelectFilter::make('state')->options(ShiftState::class),
            ])
            ->recordActions([
                ViewAction::make(),
            ])
            ->defaultSort('produced_on', 'desc');
    }
}
