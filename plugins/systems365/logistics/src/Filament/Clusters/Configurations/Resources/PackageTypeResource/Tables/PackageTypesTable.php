<?php

namespace Systems365\Logistics\Filament\Clusters\Configurations\Resources\PackageTypeResource\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Systems365\Logistics\Filament\Clusters\Configurations\Resources\PackageTypeResource;
use Systems365\Logistics\Models\PackageType;

class PackageTypesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                PackageTypeResource::nameColumn(),
                PackageTypeResource::codeColumn(),
                TextColumn::make('length_cm')
                    ->label(__('logistics::filament/clusters/configurations/resources/package-type.columns.size'))
                    ->state(fn (PackageType $record): ?string => $record->length_cm !== null && $record->width_cm !== null && $record->height_cm !== null
                        ? rtrim(rtrim((string) $record->length_cm, '0'), '.').' × '.rtrim(rtrim((string) $record->width_cm, '0'), '.').' × '.rtrim(rtrim((string) $record->height_cm, '0'), '.').' cm'
                        : null)
                    ->placeholder('—')
                    ->visibleFrom('md'),
                TextColumn::make('max_weight_kg')
                    ->label(__('logistics::filament/clusters/configurations/resources/package-type.columns.max-weight'))
                    ->numeric()
                    ->suffix(' kg')
                    ->placeholder('—')
                    ->visibleFrom('md'),
                PackageTypeResource::companyColumn(),
                PackageTypeResource::activeColumn(),
            ])
            ->filters([
                PackageTypeResource::activeFilter(),
                PackageTypeResource::companyFilter(),
            ])
            ->reorderable('sort')
            ->defaultSort('sort')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
