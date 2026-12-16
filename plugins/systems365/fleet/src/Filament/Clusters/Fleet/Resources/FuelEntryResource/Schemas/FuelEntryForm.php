<?php

namespace Systems365\Fleet\Filament\Clusters\Fleet\Resources\FuelEntryResource\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Systems365\Fleet\Enums\FuelType;
use Systems365\Fleet\Models\Driver;
use Systems365\Fleet\Models\FuelEntry;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Fleet\Support\FleetAccess;
use Systems365\Fleet\Support\FleetFiles;

class FuelEntryForm
{
    protected const LANG = 'fleet::records';

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('vehicle_id')
                    ->label(__(self::LANG.'.fields.vehicle'))
                    ->options(fn (): array => static::vehicleOptions())
                    ->searchable()
                    ->required()
                    ->live(),
                Select::make('driver_id')
                    ->label(__(self::LANG.'.fields.driver'))
                    ->options(fn (Get $get): array => static::driverOptions($get('vehicle_id')))
                    ->searchable(),
                DateTimePicker::make('filled_at')
                    ->label(__(self::LANG.'.fields.filled-at'))
                    ->native(false)
                    ->seconds(false)
                    ->default(now())
                    ->maxDate(now()->endOfDay())
                    ->required(),
                Select::make('fuel_type')
                    ->label(__(self::LANG.'.fields.fuel-type'))
                    ->options(FuelType::class)
                    ->default(FuelType::DIESEL->value)
                    ->required(),
                TextInput::make('litres')
                    ->label(__(self::LANG.'.fields.litres'))
                    ->numeric()
                    ->minValue(0.01)
                    ->required(),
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
                TextInput::make('station')
                    ->label(__(self::LANG.'.fields.station'))
                    ->maxLength(255),
                static::receipt(FuelEntry::FILE_DIRECTORY),
                Textarea::make('notes')
                    ->label(__(self::LANG.'.fields.notes'))
                    ->rows(2)
                    ->columnSpanFull(),
            ])
            ->columns(2);
    }

    /**
     * A receipt stored by FleetFiles under the chosen vehicle's company.
     */
    public static function receipt(string $directory): FileUpload
    {
        return FileUpload::make('receipt_path')
            ->label(__(self::LANG.'.fields.receipt'))
            ->disk('public')
            ->preserveFilenames(false)
            ->preventFilePathTampering()
            ->fetchFileInformation(false)
            ->acceptedFileTypes(array_keys(FleetFiles::TYPES))
            ->maxSize(FleetFiles::MAX_KB)
            ->saveUploadedFileUsing(function (TemporaryUploadedFile $file, Get $get) use ($directory): string {
                $companyId = Vehicle::query()->whereKey($get('vehicle_id'))->value('company_id');

                if (! $companyId) {
                    throw ValidationException::withMessages(['receipt_path' => __(self::LANG.'.errors.vehicle-required')]);
                }

                return FleetFiles::store($file, (int) $companyId, $directory, 'receipt_path');
            })
            ->columnSpanFull();
    }

    /**
     * @return array<int, string>
     */
    public static function vehicleOptions(): array
    {
        return Vehicle::query()
            ->where('is_active', true)
            ->whereIn('company_id', FleetAccess::enabledCompanyIds())
            ->orderBy('registration_no')
            ->get(['id', 'registration_no', 'name'])
            ->mapWithKeys(fn (Vehicle $vehicle): array => [$vehicle->id => trim($vehicle->registration_no.' '.($vehicle->name ? '· '.$vehicle->name : ''))])
            ->all();
    }

    /**
     * Drivers of the chosen vehicle's company only.
     *
     * @return array<int, string>
     */
    protected static function driverOptions(mixed $vehicleId): array
    {
        $companyId = filled($vehicleId) ? Vehicle::query()->whereKey($vehicleId)->value('company_id') : null;

        if (! $companyId) {
            return [];
        }

        return Driver::query()
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }
}
