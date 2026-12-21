<?php

namespace Systems365\WaterFactory\Filament\Clusters\Configurations\Resources\BaggerResource\Schemas;

use Filament\Forms\Components\Radio;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Systems365\WaterFactory\Enums\BaggerPayBasis;
use Systems365\WaterFactory\Filament\Clusters\Configurations\Resources\BaggerResource;

class BaggerForm
{
    public static function configure(Schema $schema): Schema
    {
        $lang = BaggerResource::$lang.'.form.fields';

        return $schema
            ->components([
                TextInput::make('name')
                    ->label(__($lang.'.name'))
                    ->required()
                    ->maxLength(255),
                TextInput::make('phone')
                    ->label(__($lang.'.phone'))
                    ->tel()
                    ->maxLength(50),
                Radio::make('pay_basis')
                    ->label(__($lang.'.pay-basis'))
                    ->options(BaggerPayBasis::class)
                    ->default(BaggerPayBasis::FIXED->value)
                    ->inline()
                    ->required()
                    ->live(),
                TextInput::make('rate_per_bag')
                    ->label(__($lang.'.rate-per-bag'))
                    ->helperText(__($lang.'.rate-per-bag-help'))
                    ->numeric()
                    ->minValue(0.0001)
                    ->visible(fn (Get $get): bool => self::isPerBag($get('pay_basis')))
                    ->required(fn (Get $get): bool => self::isPerBag($get('pay_basis'))),
            ])
            ->columns(1);
    }

    protected static function isPerBag(mixed $basis): bool
    {
        return ($basis instanceof BaggerPayBasis ? $basis->value : $basis) === BaggerPayBasis::PER_BAG->value;
    }
}
