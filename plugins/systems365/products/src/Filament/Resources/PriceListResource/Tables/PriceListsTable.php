<?php

namespace Systems365\Product\Filament\Resources\PriceListResource\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PriceListsTable
{
    public static function configure(Table $table): Table
    {
        $lang = 'products::filament/resources/price-list.table';

        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__($lang.'.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('currency.name')
                    ->label(__($lang.'.currency')),
                TextColumn::make('kind')
                    ->label(__($lang.'.kind'))
                    ->formatStateUsing(fn ($state): string => $state?->getLabel() ?? (string) $state),
                IconColumn::make('is_active')
                    ->label(__($lang.'.active'))
                    ->boolean(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
