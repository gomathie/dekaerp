<?php

namespace Systems365\Fleet\Filament\Clusters\Configurations\Resources\VehicleTypeResource\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Systems365\Fleet\Filament\Clusters\Configurations\Resources\VehicleTypeResource;

class VehicleTypeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                VehicleTypeResource::nameField(),
                VehicleTypeResource::codeField(),
                TextInput::make('capacity_kg')
                    ->label(__(VehicleTypeResource::$lang.'.form.fields.capacity-kg'))
                    ->numeric()
                    ->minValue(0)
                    ->suffix('kg'),
                TextInput::make('capacity_m3')
                    ->label(__(VehicleTypeResource::$lang.'.form.fields.capacity-m3'))
                    ->numeric()
                    ->minValue(0)
                    ->suffix('m³'),
                Toggle::make('is_trailer')
                    ->label(__(VehicleTypeResource::$lang.'.form.fields.is-trailer'))
                    ->helperText(__(VehicleTypeResource::$lang.'.form.fields.is-trailer-help')),
                VehicleTypeResource::companyField(),
                VehicleTypeResource::activeField(),
            ])
            ->columns(1);
    }
}
