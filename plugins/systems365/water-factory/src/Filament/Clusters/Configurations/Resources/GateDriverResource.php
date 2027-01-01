<?php

namespace Systems365\WaterFactory\Filament\Clusters\Configurations\Resources;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Systems365\Fleet\Models\Driver;
use Systems365\Partner\Models\Partner;
use Systems365\WaterFactory\Filament\Clusters\Configurations;
use Systems365\WaterFactory\Filament\Clusters\Configurations\Resources\GateDriverResource\Pages\ManageGateDrivers;
use Systems365\WaterFactory\Models\GateDriver;
use Systems365\WaterFactory\Support\TruckDeliveries;

/** Drivers who buy and load at the gate (plan 13 D-GF-15). */
class GateDriverResource extends Resource
{
    protected static ?string $model = GateDriver::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-identification';

    protected static ?int $navigationSort = 35;

    protected static ?string $cluster = Configurations::class;

    protected static ?string $slug = 'gate-drivers';

    protected static string $lang = 'water-factory::filament/clusters/configurations/resources/gate-driver';

    public static function getModelLabel(): string
    {
        return __(static::$lang.'.model');
    }

    public static function getNavigationLabel(): string
    {
        return __(static::$lang.'.navigation.title');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__(static::$lang.'.name'))->required()->maxLength(255),
            TextInput::make('phone')->label(__(static::$lang.'.phone'))->tel()->maxLength(30),
            Select::make('customer_id')
                ->label(__(static::$lang.'.customer'))
                ->options(fn (): array => Partner::query()->orderBy('name')->limit(500)->pluck('name', 'id')->all())
                ->searchable(),
            Select::make('fleet_driver_id')
                ->label(__(static::$lang.'.fleet-driver'))
                ->helperText(__(static::$lang.'.fleet-driver-help'))
                ->options(fn (): array => Driver::query()->orderBy('name')->pluck('name', 'id')->all())
                ->searchable()
                // Fleet is optional for the factory: no Fleet, no field.
                ->visible(fn (): bool => TruckDeliveries::fleetAvailableFor((int) current_company_id())),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__(static::$lang.'.name'))->searchable()->sortable(),
                TextColumn::make('phone')->label(__(static::$lang.'.phone'))->searchable(),
                TextColumn::make('customer.name')->label(__(static::$lang.'.customer')),
                TextColumn::make('last_vehicle_registration')->label(__(static::$lang.'.last-vehicle'))->searchable(),
                TextColumn::make('last_seen_at')->label(__(static::$lang.'.last-seen'))->since()->sortable(),
            ])
            ->defaultSort('last_seen_at', 'desc')
            ->filters([TrashedFilter::make()])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->label(__(static::$lang.'.remove')),
                RestoreAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageGateDrivers::route('/'),
        ];
    }
}
