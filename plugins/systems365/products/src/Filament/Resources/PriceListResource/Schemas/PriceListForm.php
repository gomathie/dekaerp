<?php

namespace Systems365\Product\Filament\Resources\PriceListResource\Schemas;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Systems365\Product\Enums\PriceListKind;
use Systems365\Product\Models\PriceList;
use Systems365\Product\Models\Product;
use Systems365\Support\Models\Currency;

class PriceListForm
{
    public static function configure(Schema $schema): Schema
    {
        $lang = 'products::filament/resources/price-list.form';

        return $schema
            ->components([
                TextInput::make('name')
                    ->label(__($lang.'.name'))
                    ->required()
                    ->maxLength(255),
                Select::make('currency_id')
                    ->label(__($lang.'.currency'))
                    // A company picks only its own currencies (CR-6), like every other form.
                    ->options(fn (?PriceList $record): array => Currency::query()->active()->permittedFor($record?->company_id ?: current_company_id())->orderBy('name')->pluck('name', 'id')->all())
                    ->required()
                    ->searchable(),
                Select::make('kind')
                    ->label(__($lang.'.kind'))
                    ->options(PriceListKind::class)
                    ->default(PriceListKind::PER_ITEM)
                    ->required()
                    ->live(),
                TextInput::make('percentage')
                    ->label(__($lang.'.percentage'))
                    ->numeric()
                    ->visible(fn (Get $get): bool => $get('kind') === PriceListKind::PERCENTAGE->value || $get('kind') === PriceListKind::PERCENTAGE)
                    ->required(fn (Get $get): bool => $get('kind') === PriceListKind::PERCENTAGE->value || $get('kind') === PriceListKind::PERCENTAGE),
                Toggle::make('is_active')
                    ->label(__($lang.'.active'))
                    ->default(true),
                Repeater::make('items')
                    ->label(__($lang.'.items'))
                    ->relationship()
                    ->visible(fn (Get $get): bool => $get('kind') === PriceListKind::PER_ITEM->value || $get('kind') === PriceListKind::PER_ITEM || blank($get('kind')))
                    ->schema([
                        Select::make('product_id')
                            ->label(__($lang.'.product'))
                            ->options(fn (): array => Product::query()->orderBy('name')->pluck('name', 'id')->all())
                            ->searchable()
                            ->required(),
                        TextInput::make('min_quantity')
                            ->label(__($lang.'.min-quantity'))
                            ->numeric()
                            ->default(1)
                            ->minValue(0)
                            ->required(),
                        TextInput::make('fixed_price')
                            ->label(__($lang.'.price'))
                            ->numeric()
                            ->minValue(0)
                            ->required(),
                    ])
                    ->columns(3)
                    ->defaultItems(0),
            ]);
    }
}
