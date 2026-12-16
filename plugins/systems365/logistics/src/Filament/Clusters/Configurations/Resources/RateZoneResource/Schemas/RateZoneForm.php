<?php

namespace Systems365\Logistics\Filament\Clusters\Configurations\Resources\RateZoneResource\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Systems365\Logistics\Filament\Clusters\Configurations\Resources\RateZoneResource;
use Systems365\Support\Models\Country;
use Systems365\Support\Models\State;

class RateZoneForm
{
    public static function configure(Schema $schema): Schema
    {
        $lang = RateZoneResource::$lang.'.fields';

        return $schema
            ->components([
                RateZoneResource::nameField(),
                // A zone is always one company's (D19): no shared rows.
                RateZoneResource::companyField()->required(),
                Select::make('country_id')
                    ->label(__($lang.'.country'))
                    ->options(fn (): array => Country::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->searchable()
                    ->live()
                    ->afterStateUpdated(fn (Set $set) => $set('state_id', null)),
                Select::make('state_id')
                    ->label(__($lang.'.state'))
                    ->options(fn (Get $get): array => $get('country_id')
                        ? State::query()->where('country_id', $get('country_id'))->orderBy('name')->pluck('name', 'id')->all()
                        : [])
                    ->searchable(),
                TextInput::make('zip_prefixes')
                    ->label(__($lang.'.zip-prefixes'))
                    ->helperText(__($lang.'.zip-prefixes-helper'))
                    ->maxLength(500),
            ])
            ->columns(1);
    }
}
