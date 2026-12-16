<?php

namespace Systems365\Fleet\Filament\Clusters\Fleet\Resources\VehicleBookingResource\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Carbon;
use Systems365\Fleet\Enums\BookingPurpose;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Fleet\Services\VehicleBookingService;
use Systems365\Support\Services\CompanyContext;

/**
 * "Book a vehicle" (Fleet plan B3, mockup approved 2026-12-05). The vehicle
 * list holds only what VehicleBookingService::freeVehicles() offers for the
 * chosen period; the service checks again when the request is saved.
 */
class VehicleBookingForm
{
    protected static string $lang = 'fleet::bookings.form';

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(['default' => 1, 'sm' => 2])
                    ->schema([
                        DateTimePicker::make('starts_at')
                            ->label(__(static::$lang.'.fields.starts-at'))
                            ->seconds(false)
                            ->minDate(now()->startOfDay())
                            ->required()
                            ->live(onBlur: true),
                        DateTimePicker::make('ends_at')
                            ->label(__(static::$lang.'.fields.ends-at'))
                            ->seconds(false)
                            ->after('starts_at')
                            ->required()
                            ->live(onBlur: true),
                        Select::make('purpose')
                            ->label(__(static::$lang.'.fields.purpose'))
                            ->options(BookingPurpose::class)
                            ->required(),
                        TextInput::make('destination')
                            ->label(__(static::$lang.'.fields.destination'))
                            ->maxLength(255),
                    ]),
                Textarea::make('reason')
                    ->label(__(static::$lang.'.fields.reason'))
                    ->required()
                    ->maxLength(2000)
                    ->rows(3),
                Grid::make(['default' => 1, 'sm' => 2])
                    ->schema([
                        Toggle::make('needs_driver')
                            ->label(__(static::$lang.'.fields.needs-driver'))
                            // VB5: a company without driver records is not
                            // blocked, only reminded; with records the
                            // service checks the licence.
                            ->helperText(__(static::$lang.'.fields.needs-driver-helper'))
                            ->inline(false),
                        TextInput::make('passengers')
                            ->label(__(static::$lang.'.fields.passengers'))
                            ->integer()
                            ->minValue(0)
                            ->maxValue(99),
                    ]),
                Select::make('vehicle_id')
                    ->label(__(static::$lang.'.fields.vehicle'))
                    ->helperText(fn (Get $get): string => static::vehicleOptions($get) === []
                        ? __(static::$lang.'.fields.vehicle-none')
                        : __(static::$lang.'.fields.vehicle-helper'))
                    ->options(fn (Get $get): array => static::vehicleOptions($get))
                    ->searchable()
                    ->required(),
            ]);
    }

    /**
     * @return array<int, string>
     */
    public static function vehicleOptions(Get $get, ?int $companyId = null, ?int $ignoreBookingId = null): array
    {
        try {
            $from = filled($get('starts_at')) ? Carbon::parse($get('starts_at')) : null;
            $until = filled($get('ends_at')) ? Carbon::parse($get('ends_at')) : null;
        } catch (\Throwable) {
            return [];
        }

        if (! $from || ! $until) {
            return [];
        }

        return static::label(app(VehicleBookingService::class)->freeVehicles(
            $companyId ?? (int) app(CompanyContext::class)->currentId(),
            $from,
            $until,
            $ignoreBookingId,
        ));
    }

    /**
     * @param  iterable<Vehicle>  $vehicles
     * @return array<int, string>
     */
    public static function label(iterable $vehicles): array
    {
        $options = [];

        foreach ($vehicles as $vehicle) {
            $options[$vehicle->getKey()] = filled($vehicle->name)
                ? $vehicle->registration_no.' · '.$vehicle->name
                : (string) $vehicle->registration_no;
        }

        return $options;
    }
}
