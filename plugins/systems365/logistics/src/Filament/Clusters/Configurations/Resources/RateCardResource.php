<?php

namespace Systems365\Logistics\Filament\Clusters\Configurations\Resources;

use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Systems365\Logistics\Filament\Clusters\Configurations;
use Systems365\Logistics\Filament\Clusters\Configurations\Resources\Concerns\ConfiguresCompanyScope;
use Systems365\Logistics\Filament\Clusters\Configurations\Resources\RateCardResource\Pages\ManageRateCards;
use Systems365\Logistics\Filament\Clusters\Configurations\Resources\RateCardResource\Schemas\RateCardForm;
use Systems365\Logistics\Filament\Clusters\Configurations\Resources\RateCardResource\Tables\RateCardsTable;
use Systems365\Logistics\Models\RateCard;

/**
 * Standard prices for Logistics charges (WP-19, D19). Applied to a shipment
 * through "Price from rate card" on its charges (RateCalculator).
 */
class RateCardResource extends Resource
{
    use ConfiguresCompanyScope;

    protected static ?string $model = RateCard::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-currency-dollar';

    protected static ?int $navigationSort = 5;

    protected static ?string $cluster = Configurations::class;

    protected static ?string $recordTitleAttribute = 'name';

    public static string $lang = 'logistics::rates.cards';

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
        return RateCardForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RateCardsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageRateCards::route('/'),
        ];
    }
}
