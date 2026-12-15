<?php

namespace Systems365\Fleet\Filament\Clusters\Fleet\Resources\ServiceEntryResource\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Systems365\Fleet\Filament\Clusters\Fleet\Resources\FuelEntryResource\Schemas\FuelEntryForm;
use Systems365\Fleet\Models\ServiceEntry;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Partner\Enums\AccountType;
use Systems365\Partner\Models\Partner;

class ServiceEntryForm
{
    protected const LANG = 'fleet::records';

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('vehicle_id')
                    ->label(__(self::LANG.'.fields.vehicle'))
                    ->options(fn (): array => FuelEntryForm::vehicleOptions())
                    ->searchable()
                    ->required()
                    ->live(),
                DatePicker::make('serviced_at')
                    ->label(__(self::LANG.'.fields.serviced-at'))
                    ->native(false)
                    ->default(today())
                    ->maxDate(today())
                    ->required(),
                TextInput::make('description')
                    ->label(__(self::LANG.'.fields.description'))
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),
                Select::make('vendor_id')
                    ->label(__(self::LANG.'.fields.vendor'))
                    ->options(fn (Get $get): array => static::vendorOptions($get('vehicle_id')))
                    ->searchable(),
                TextInput::make('amount')
                    ->label(__(self::LANG.'.fields.amount'))
                    ->numeric()
                    ->minValue(0)
                    ->required(),
                TextInput::make('odometer')
                    ->label(__(self::LANG.'.fields.odometer'))
                    ->helperText(__(self::LANG.'.fields.odometer-helper'))
                    ->numeric()
                    ->minValue(0),
                FuelEntryForm::receipt(ServiceEntry::FILE_DIRECTORY),
                Textarea::make('notes')
                    ->label(__(self::LANG.'.fields.notes'))
                    ->rows(2)
                    ->columnSpanFull(),
            ])
            ->columns(2);
    }

    /**
     * The garage: a contact of the vehicle's company, or a shared one.
     *
     * @return array<int, string>
     */
    protected static function vendorOptions(mixed $vehicleId): array
    {
        $companyId = filled($vehicleId) ? Vehicle::query()->whereKey($vehicleId)->value('company_id') : null;

        if (! $companyId) {
            return [];
        }

        return Partner::query()
            ->where('account_type', '!=', AccountType::ADDRESS)
            ->where(fn ($query) => $query->where('company_id', $companyId)->orWhereNull('company_id'))
            ->orderBy('name')
            ->limit(500)
            ->pluck('name', 'id')
            ->all();
    }
}
