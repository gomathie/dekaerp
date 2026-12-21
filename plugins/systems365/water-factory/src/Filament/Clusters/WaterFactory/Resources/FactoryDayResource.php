<?php

namespace Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources;

use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory;
use Systems365\WaterFactory\Filament\Clusters\WaterFactory\Resources\FactoryDayResource\Pages\ManageFactoryDays;
use Systems365\WaterFactory\Models\FactoryDay;

/** Closed factory days with their floor counts (plan 13 §6.6). */
class FactoryDayResource extends Resource
{
    protected static ?string $model = FactoryDay::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?int $navigationSort = 5;

    protected static ?string $cluster = WaterFactory::class;

    protected static ?string $slug = 'factory-days';

    protected static string $lang = 'water-factory::filament/clusters/water-factory/resources/factory-day';

    public static function getModelLabel(): string
    {
        return __(static::$lang.'.model');
    }

    public static function getNavigationLabel(): string
    {
        return __(static::$lang.'.navigation.title');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('business_date', 'desc')
            ->columns([
                TextColumn::make('business_date')->label(__(static::$lang.'.columns.date'))->date()->sortable(),
                TextColumn::make('opening')->label(__(static::$lang.'.columns.opening'))->numeric(0),
                TextColumn::make('produced')->label(__(static::$lang.'.columns.produced'))->numeric(0),
                TextColumn::make('loaded_gate')->label(__(static::$lang.'.columns.loaded-gate'))->numeric(0),
                TextColumn::make('loaded_trucks')->label(__(static::$lang.'.columns.loaded-trucks'))->numeric(0),
                TextColumn::make('expected')->label(__(static::$lang.'.columns.expected'))->numeric(0),
                TextColumn::make('floor_count')->label(__(static::$lang.'.columns.counted'))->numeric(0),
                TextColumn::make('variance')
                    ->label(__(static::$lang.'.columns.variance'))
                    ->numeric(0)
                    ->color(fn ($state): ?string => (float) $state < 0 ? 'danger' : ((float) $state > 0 ? 'warning' : null)),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageFactoryDays::route('/'),
        ];
    }
}
