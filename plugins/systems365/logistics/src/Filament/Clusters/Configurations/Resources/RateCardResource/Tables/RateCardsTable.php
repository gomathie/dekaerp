<?php

namespace Systems365\Logistics\Filament\Clusters\Configurations\Resources\RateCardResource\Tables;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Systems365\Logistics\Filament\Clusters\Configurations\Resources\RateCardResource;

class RateCardsTable
{
    public static function configure(Table $table): Table
    {
        $lang = RateCardResource::$lang.'.fields';

        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['serviceType:id,name', 'currency:id,name', 'company:id,name']))
            ->columns([
                RateCardResource::nameColumn(),
                TextColumn::make('serviceType.name')
                    ->label(__($lang.'.service-type'))
                    ->placeholder(__($lang.'.any-service-type')),
                TextColumn::make('basis')
                    ->label(__($lang.'.basis'))
                    ->badge()
                    ->visibleFrom('sm'),
                TextColumn::make('currency.name')
                    ->label(__($lang.'.currency'))
                    ->visibleFrom('md'),
                TextColumn::make('valid_from')
                    ->label(__($lang.'.valid-from'))
                    ->date()
                    ->placeholder('—')
                    ->visibleFrom('md'),
                TextColumn::make('valid_until')
                    ->label(__($lang.'.valid-until'))
                    ->date()
                    ->placeholder('—')
                    ->visibleFrom('md'),
                RateCardResource::companyColumn(),
                RateCardResource::activeColumn(),
            ])
            ->filters([
                RateCardResource::activeFilter(),
                RateCardResource::companyFilter(),
            ])
            ->defaultSort('name')
            ->recordActions([
                EditAction::make()->slideOver(),
                DeleteAction::make(),
            ]);
    }
}
