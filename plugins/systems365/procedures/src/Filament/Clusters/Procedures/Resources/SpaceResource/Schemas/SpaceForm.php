<?php

namespace Systems365\Procedure\Filament\Clusters\Procedures\Resources\SpaceResource\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Systems365\Procedure\Filament\Clusters\Procedures\Resources\SpaceResource;

class SpaceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label(__('procedures::procedures.spaces.fields.name'))
                    ->placeholder(__('procedures::procedures.spaces.fields.name-placeholder'))
                    ->required()
                    ->maxLength(120),
                Select::make('icon')
                    ->label(__('procedures::procedures.spaces.fields.icon'))
                    ->options(collect(SpaceResource::ICONS)->mapWithKeys(fn (string $key, string $icon): array => [
                        $icon => __('procedures::procedures.spaces.icons.'.$key),
                    ])->all())
                    // Only a listed icon is stored (see SpaceResource::ICONS).
                    ->in(array_keys(SpaceResource::ICONS))
                    ->default('heroicon-o-folder')
                    ->native(false),
                TextInput::make('sort')
                    ->label(__('procedures::procedures.spaces.fields.sort'))
                    ->numeric()
                    ->integer()
                    ->minValue(0)
                    ->maxValue(9999)
                    ->default(0),
            ])
            ->columns(3);
    }
}
