<?php

namespace Systems365\Logistics\Filament\Clusters\Configurations\Resources;

use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Systems365\Logistics\Filament\Clusters\Configurations;
use Systems365\Logistics\Filament\Clusters\Configurations\Resources\Concerns\ConfiguresCompanyScope;
use Systems365\Logistics\Filament\Clusters\Configurations\Resources\RateZoneResource\Pages\ManageRateZones;
use Systems365\Logistics\Filament\Clusters\Configurations\Resources\RateZoneResource\Schemas\RateZoneForm;
use Systems365\Logistics\Filament\Clusters\Configurations\Resources\RateZoneResource\Tables\RateZonesTable;
use Systems365\Logistics\Models\RateZone;

/**
 * Destinations rate cards price by (WP-19, O6).
 */
class RateZoneResource extends Resource
{
    use ConfiguresCompanyScope;

    protected static ?string $model = RateZone::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-globe-alt';

    protected static ?int $navigationSort = 6;

    protected static ?string $cluster = Configurations::class;

    protected static ?string $recordTitleAttribute = 'name';

    public static string $lang = 'logistics::rates.zones';

    public static function getModelLabel(): string
    {
        return __(static::$lang.'.model');
    }

    public static function getNavigationLabel(): string
    {
        return __(static::$lang.'.navigation');
    }

    public static function form(Schema $schema): Schema
    {
        return RateZoneForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RateZonesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageRateZones::route('/'),
        ];
    }
}
