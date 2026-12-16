<?php

namespace Systems365\Logistics\Filament\Clusters\Configurations\Resources\RateCardResource\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Systems365\Logistics\Enums\RateBasis;
use Systems365\Logistics\Filament\Clusters\Configurations\Resources\RateCardResource;
use Systems365\Logistics\Models\RateZone;
use Systems365\Logistics\Models\ServiceType;
use Systems365\Product\Models\Product;
use Systems365\Support\Models\Currency;

class RateCardForm
{
    public static function configure(Schema $schema): Schema
    {
        $lang = RateCardResource::$lang.'.fields';

        return $schema
            ->components([
                RateCardResource::nameField(),
                // A card is always one company's (D19): no shared rows. Its
                // product and zones are picked from that company only.
                RateCardResource::companyField()->required()->live(),
                Select::make('service_type_id')
                    ->label(__($lang.'.service-type'))
                    ->placeholder(__($lang.'.any-service-type'))
                    ->options(fn (): array => ServiceType::query()->active()->orderBy('sort')->pluck('name', 'id')->all())
                    ->searchable(),
                Select::make('basis')
                    ->label(__($lang.'.basis'))
                    ->options(RateBasis::class)
                    ->default(RateBasis::WEIGHT)
                    ->required()
                    ->live()
                    ->native(false),
                Select::make('product_id')
                    ->label(__($lang.'.product'))
                    ->helperText(__($lang.'.product-helper'))
                    ->options(fn (Get $get): array => $get('company_id')
                        ? Product::withoutGlobalScopes()->whereNull('deleted_at')->where('company_id', $get('company_id'))->orderBy('name')->pluck('name', 'id')->all()
                        : [])
                    ->searchable()
                    ->required(),
                Select::make('currency_id')
                    ->label(__($lang.'.currency'))
                    // CR-6: the company's permitted currencies, as on the shipment.
                    ->options(fn (Get $get): array => Currency::query()->active()->permittedFor($get('company_id') ?: current_company_id())->orderBy('name')->pluck('name', 'id')->all())
                    ->searchable()
                    ->required(),
                DatePicker::make('valid_from')
                    ->label(__($lang.'.valid-from')),
                DatePicker::make('valid_until')
                    ->label(__($lang.'.valid-until'))
                    ->afterOrEqual('valid_from'),
                TextInput::make('free_over_amount')
                    ->label(__($lang.'.free-over'))
                    ->helperText(__($lang.'.free-over-helper'))
                    ->numeric()
                    ->minValue(0),
                RateCardResource::activeField(),
                Repeater::make('lines')
                    ->label(__($lang.'.lines'))
                    ->relationship()
                    ->orderColumn('sort')
                    ->defaultItems(1)
                    ->minItems(1)
                    ->schema([
                        Select::make('rate_zone_id')
                            ->label(__($lang.'.zone'))
                            ->placeholder(__($lang.'.everywhere'))
                            ->options(fn (Get $get): array => $get('../../company_id')
                                ? RateZone::withoutGlobalScopes()->where('company_id', $get('../../company_id'))->orderBy('name')->pluck('name', 'id')->all()
                                : []),
                        TextInput::make('min_measure')
                            ->label(fn (Get $get): string => __($lang.'.from', ['unit' => static::unit($get('../../basis'))]))
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->required()
                            ->hidden(fn (Get $get): bool => static::isFlat($get('../../basis'))),
                        TextInput::make('max_measure')
                            ->label(fn (Get $get): string => __($lang.'.to', ['unit' => static::unit($get('../../basis'))]))
                            ->helperText(__($lang.'.to-helper'))
                            ->numeric()
                            ->gt('min_measure')
                            ->hidden(fn (Get $get): bool => static::isFlat($get('../../basis'))),
                        TextInput::make('fixed_price')
                            ->label(__($lang.'.fixed-price'))
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->required(),
                        TextInput::make('unit_price')
                            ->label(fn (Get $get): string => __($lang.'.unit-price', ['unit' => static::unit($get('../../basis'))]))
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->hidden(fn (Get $get): bool => static::isFlat($get('../../basis'))),
                    ])
                    ->columns(5)
                    ->columnSpanFull(),
            ])
            ->columns(2);
    }

    protected static function basis(mixed $state): RateBasis
    {
        return $state instanceof RateBasis ? $state : (RateBasis::tryFrom((string) $state) ?? RateBasis::WEIGHT);
    }

    protected static function isFlat(mixed $state): bool
    {
        return static::basis($state) === RateBasis::FLAT;
    }

    protected static function unit(mixed $state): string
    {
        return static::basis($state)->unit();
    }
}
