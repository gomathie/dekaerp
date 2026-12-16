<?php

namespace Systems365\Logistics\Filament\Clusters\Configurations\Resources\RateZoneResource\Tables;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Systems365\Logistics\Filament\Clusters\Configurations\Resources\RateZoneResource;
use Systems365\Logistics\Models\RateLine;
use Systems365\Logistics\Models\RateZone;

class RateZonesTable
{
    public static function configure(Table $table): Table
    {
        $lang = RateZoneResource::$lang.'.fields';

        return $table
            ->columns([
                RateZoneResource::nameColumn(),
                TextColumn::make('country.name')
                    ->label(__($lang.'.country'))
                    ->placeholder('—'),
                TextColumn::make('state.name')
                    ->label(__($lang.'.state'))
                    ->placeholder('—')
                    ->visibleFrom('md'),
                TextColumn::make('zip_prefixes')
                    ->label(__($lang.'.zip-prefixes'))
                    ->placeholder('—')
                    ->visibleFrom('md'),
                RateZoneResource::companyColumn(),
            ])
            ->filters([
                RateZoneResource::companyFilter(),
            ])
            ->defaultSort('name')
            ->recordActions([
                EditAction::make(),
                // A zone a rate line uses is not deletable (the key restricts
                // it too): its prices would otherwise apply everywhere.
                DeleteAction::make()
                    ->visible(fn (RateZone $record): bool => ! RateLine::withoutGlobalScopes()->where('rate_zone_id', $record->id)->exists()),
            ]);
    }
}
