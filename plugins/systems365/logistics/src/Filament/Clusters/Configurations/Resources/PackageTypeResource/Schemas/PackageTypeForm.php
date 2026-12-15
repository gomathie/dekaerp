<?php

namespace Systems365\Logistics\Filament\Clusters\Configurations\Resources\PackageTypeResource\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Schema;
use Systems365\Logistics\Filament\Clusters\Configurations\Resources\PackageTypeResource;

class PackageTypeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                PackageTypeResource::nameField(),
                PackageTypeResource::codeField(),
                PackageTypeResource::companyField(),
                // Parcel template (WP-20): one package's size and weight, so
                // cargo lines fill from it, and the most it may carry (O8).
                Fieldset::make(__('logistics::filament/clusters/configurations/resources/package-type.fields.template'))
                    ->schema([
                        static::measure('length_cm', 'length', 'cm'),
                        static::measure('width_cm', 'width', 'cm'),
                        static::measure('height_cm', 'height', 'cm'),
                        static::measure('weight_kg', 'weight', 'kg'),
                        static::measure('max_weight_kg', 'max-weight', 'kg')
                            ->helperText(__('logistics::filament/clusters/configurations/resources/package-type.fields.max-weight-helper')),
                    ])
                    ->columns(2),
                PackageTypeResource::activeField(),
            ])
            ->columns(1);
    }

    protected static function measure(string $name, string $label, string $unit): TextInput
    {
        return TextInput::make($name)
            ->label(__('logistics::filament/clusters/configurations/resources/package-type.fields.'.$label))
            ->numeric()
            ->minValue(0)
            ->suffix($unit);
    }
}
