<?php

namespace App\Support\Demo;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Systems365\Fleet\Enums\BookingPurpose;
use Systems365\Fleet\Enums\DocumentType;
use Systems365\Fleet\Enums\FuelType;
use Systems365\Fleet\Enums\VehicleOwnership;
use Systems365\Fleet\Models\Document;
use Systems365\Fleet\Models\Driver;
use Systems365\Fleet\Models\FuelEntry;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Fleet\Models\VehicleBooking;
use Systems365\Fleet\Models\VehicleType;
use Systems365\Fleet\Services\VehicleBookingService;
use Systems365\Fleet\Services\VehicleLogService;
use Systems365\Fleet\Support\FleetAccess;
use Throwable;

/**
 * Sample vehicles as a GPS platform would list them (unit ids, last
 * position around Accra), but entered by hand: the demo has no live GPS
 * link and writes no telematics run, so nothing claims a sync happened
 * (owner, 2026-12-26). Papers, fuel through the fleet log and bookings
 * through the booking service.
 */
class DemoFleet
{
    /** Points around Accra, Tema and Kasoa. */
    protected const POSITIONS = [
        [5.6037, -0.1870], [5.6698, -0.0166], [5.5560, -0.1969], [5.6500, -0.1500],
        [5.5320, -0.4250], [5.6145, -0.2050], [5.6360, -0.1670],
    ];

    protected DemoPopulator $demo;

    /** @var list<string> */
    protected array $notes = [];

    public function run(DemoPopulator $demo): string
    {
        $this->demo = $demo;
        $companyId = $demo->company()->id;

        if (! $demo->installedPlugin('fleet') || ! FleetAccess::enabledFor($companyId)) {
            return 'skipped: Fleet is not available for this company.';
        }

        $vehicles = [];
        $created = 0;

        foreach ($this->demo->profile()->vehicles() as $index => [$registration, $name, $type, $capacity]) {
            $vehicle = Vehicle::withoutGlobalScopes()->where('company_id', $companyId)->where('registration_no', $registration)->first();

            if (! $vehicle) {
                [$latitude, $longitude] = self::POSITIONS[$index % count(self::POSITIONS)];
                $vehicle = Vehicle::query()->create([
                    'registration_no'       => $registration,
                    'name'                  => $name,
                    'ownership'             => $index === 2 ? VehicleOwnership::LEASED : VehicleOwnership::OWNED,
                    'capacity_kg'           => $capacity,
                    'telematics_device_ref' => sprintf('35%013d', 8812000000 + $index * 7919),
                    'telematics_agent_id'   => (string) (24100 + $index),
                    'last_latitude'         => $latitude,
                    'last_longitude'        => $longitude,
                    'last_located_at'       => now()->subMinutes(5 + $index * 7),
                    'is_active'             => true,
                    'is_bookable'           => true,
                    'vehicle_type_id'       => $this->type($type, $capacity)->id,
                    'company_id'            => $companyId,
                ]);
                $created++;
            }

            $vehicles[] = $vehicle;
        }

        $drivers = $this->drivers();
        $this->documents($vehicles, $drivers);
        $this->savepoint('fuel log', fn () => $this->fuel($vehicles, $drivers));
        $this->savepoint('bookings', fn () => $this->bookings($vehicles, $drivers));

        return trim("{$created} vehicle(s), ".count($drivers).' drivers, papers. '.implode(' ', $this->notes));
    }

    protected function type(string $name, int $capacity): VehicleType
    {
        $companyId = $this->demo->company()->id;

        return VehicleType::withoutGlobalScopes()->where('company_id', $companyId)->where('name', $name)->first()
            ?? VehicleType::query()->create([
                'name' => $name, 'code' => Str::upper(Str::substr(Str::slug($name, ''), 0, 6)), 'capacity_kg' => $capacity, 'is_active' => true, 'company_id' => $companyId,
            ]);
    }

    /**
     * @return list<Driver>
     */
    protected function drivers(): array
    {
        $companyId = $this->demo->company()->id;
        $rows = [
            ['Nana Agyeman', '+233 24 555 0301', 'GH-DL-448812', 'C'],
            ['Kwesi Appiah', '+233 20 555 0302', 'GH-DL-551930', 'C'],
            ['Ebo Mensah', '+233 27 555 0303', 'GH-DL-662047', 'B'],
            ['Yaw Sarfo', '+233 55 555 0304', 'GH-DL-773155', 'D'],
        ];

        return array_map(fn (array $row): Driver => Driver::withoutGlobalScopes()->where('company_id', $companyId)->where('name', $row[0])->first()
            ?? Driver::query()->create([
                'name'               => $row[0], 'phone' => $row[1], 'license_number' => $row[2], 'license_class' => $row[3],
                'license_expires_at' => now()->addYears(2)->toDateString(), 'is_active' => true, 'company_id' => $companyId,
            ]), $rows);
    }

    /**
     * Insurance and roadworthiness for each vehicle (one expiring within
     * the alert window, so the warning shows), and a licence per driver.
     *
     * @param  list<Vehicle>  $vehicles
     * @param  list<Driver>  $drivers
     */
    protected function documents(array $vehicles, array $drivers): void
    {
        foreach ($vehicles as $index => $vehicle) {
            $this->document(['vehicle_id' => $vehicle->id], DocumentType::INSURANCE, 'SIC-'.(70210 + $index), now()->addMonths(3 + $index));
            $this->document(['vehicle_id' => $vehicle->id], DocumentType::ROADWORTHINESS, 'DVLA-RW-'.(5530 + $index), $index === 1 ? now()->addDays(10) : now()->addMonths(5 + $index));
        }

        foreach ($drivers as $driver) {
            $this->document(['driver_id' => $driver->id], DocumentType::LICENCE, $driver->license_number, now()->addYears(2));
        }
    }

    protected function document(array $owner, DocumentType $type, string $number, Carbon $expires): void
    {
        $exists = Document::withoutGlobalScopes()->where($owner)->where('type', $type)->where('number', $number)->exists();

        if (! $exists) {
            Document::query()->create($owner + [
                'type' => $type, 'number' => $number, 'issued_at' => $expires->copy()->subYear()->toDateString(), 'expires_at' => $expires->toDateString(),
            ]);
        }
    }

    protected function fuel(array $vehicles, array $drivers): void
    {
        if (FuelEntry::withoutGlobalScopes()->whereIn('vehicle_id', collect($vehicles)->pluck('id'))->where('notes', 'Demo fill-up')->exists()) {
            return;
        }

        $log = app(VehicleLogService::class);

        foreach (array_slice($vehicles, 0, 5) as $index => $vehicle) {
            $odometer = 42000 + $index * 15000;

            for ($month = 6; $month >= 1; $month--) {
                $odometer += 1800 + $index * 120;
                $litres = 60 + $index * 8;
                $log->recordFuel([
                    'vehicle_id' => $vehicle->id,
                    'driver_id'  => $drivers[$index % count($drivers)]->id,
                    'filled_at'  => now()->subMonths($month)->setTime(8, 30)->toDateTimeString(),
                    'fuel_type'  => $index === 5 ? FuelType::PETROL : FuelType::DIESEL,
                    'litres'     => $litres,
                    'amount'     => round($litres * 14.5, 2),
                    'odometer'   => $odometer,
                    'station'    => $index % 2 === 0 ? 'GOIL Spintex' : 'Shell Tema Motorway',
                    'notes'      => 'Demo fill-up',
                ]);
            }
        }

        $this->notes[] = 'Fuel log for 5 vehicles.';
    }

    /** Future bookings only: the booking service refuses a start in the past. */
    protected function bookings(array $vehicles, array $drivers): void
    {
        $companyId = $this->demo->company()->id;

        if (VehicleBooking::withoutGlobalScopes()->where('company_id', $companyId)->where('reason', 'like', 'Demo:%')->exists()) {
            return;
        }

        $service = app(VehicleBookingService::class);
        $user = $this->demo->user();
        $plans = [
            [6, 2, BookingPurpose::CLIENT_VISIT, 'Demo: visit Kumasi Central Stores', 'Kumasi', true],
            [6, 5, BookingPurpose::BANK, 'Demo: bank deposit run', 'Ridge, Accra', true],
            [5, 8, BookingPurpose::AIRPORT, 'Demo: pick up visiting supplier', 'Kotoka Airport', false],
        ];

        foreach ($plans as [$vehicleIndex, $days, $purpose, $reason, $destination, $approve]) {
            $start = now()->addDays($days)->setTime(9, 0);
            $booking = $service->request($user, [
                'vehicle_id' => $vehicles[$vehicleIndex]->id, 'starts_at' => $start, 'ends_at' => $start->copy()->addHours(5),
                'purpose'    => $purpose, 'reason' => $reason, 'destination' => $destination, 'passengers' => 2, 'needs_driver' => true,
            ]);

            if ($approve && $booking->state->value === 'requested') {
                $service->approve($booking, $this->demo->approverFor($booking), null, null, $drivers[1]->id);
            }
        }

        $this->notes[] = '3 bookings.';
    }

    protected function savepoint(string $label, \Closure $work): void
    {
        try {
            DB::transaction($work);
        } catch (Throwable $exception) {
            $this->notes[] = ucfirst($label).' skipped: '.Str::limit($exception->getMessage(), 160);
        }
    }
}
