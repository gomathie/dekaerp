<?php

namespace Systems365\Fleet\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Systems365\Fleet\Enums\FuelType;
use Systems365\Fleet\Events\VehicleCostRecorded;
use Systems365\Fleet\Models\FuelEntry;
use Systems365\Fleet\Models\ServiceEntry;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Fleet\Support\FleetAccess;
use Systems365\Partner\Models\Partner;
use Systems365\Support\Models\Company;
use Systems365\Support\Services\CompanyContext;

/**
 * The only writer of fuel entries (WP-15) and service entries (O2).
 *
 * Repeats every check the screen makes (Gate::before skips policies and a
 * Livewire call can be forged): Fleet on for the vehicle's company, the
 * create permission, membership of that company. The odometer may not run
 * backwards (O3, OdometerHistory::assertNotBelow()). The entry and its
 * VehicleCostRecorded event share one transaction, so the expense Logistics
 * books from it exists exactly when the entry does.
 */
class VehicleLogService
{
    public function __construct(protected OdometerHistory $odometer) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function recordFuel(array $data): FuelEntry
    {
        $vehicle = $this->vehicle($data['vehicle_id'] ?? null);

        $this->guard($vehicle, FuelEntry::class);

        $filledAt = $this->moment($data['filled_at'] ?? null, 'filled_at');
        $litres = $this->number($data['litres'] ?? null, 'litres', min: 0.01, max: 100_000);
        $amount = $this->number($data['amount'] ?? null, 'amount', min: 0, max: 1_000_000_000);
        $odometer = $this->odometer($data['odometer'] ?? null);
        $fuelType = $data['fuel_type'] ?? null;
        $fuelType = $fuelType instanceof FuelType ? $fuelType : FuelType::tryFrom((string) $fuelType);

        if (! $fuelType) {
            throw ValidationException::withMessages(['fuel_type' => __('fleet::records.errors.fuel-type')]);
        }

        return DB::transaction(function () use ($vehicle, $data, $filledAt, $litres, $amount, $odometer, $fuelType): FuelEntry {
            $this->lock($vehicle);

            $this->odometer->assertNotBelow($vehicle, $odometer, $filledAt);

            $entry = FuelEntry::create([
                'vehicle_id'   => $vehicle->getKey(),
                'driver_id'    => filled($data['driver_id'] ?? null) ? (int) $data['driver_id'] : null,
                'filled_at'    => $filledAt,
                'fuel_type'    => $fuelType,
                'litres'       => $litres,
                'amount'       => $amount,
                'currency_id'  => $this->currencyId($vehicle, $data['currency_id'] ?? null),
                'odometer'     => $odometer,
                'station'      => filled($data['station'] ?? null) ? mb_substr((string) $data['station'], 0, 255) : null,
                'receipt_path' => filled($data['receipt_path'] ?? null) ? (string) $data['receipt_path'] : null,
                'notes'        => filled($data['notes'] ?? null) ? (string) $data['notes'] : null,
            ]);

            VehicleCostRecorded::dispatch($entry);

            return $entry->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function recordService(array $data): ServiceEntry
    {
        $vehicle = $this->vehicle($data['vehicle_id'] ?? null);

        $this->guard($vehicle, ServiceEntry::class);

        $servicedAt = $this->moment($data['serviced_at'] ?? null, 'serviced_at')->startOfDay();
        $amount = $this->number($data['amount'] ?? null, 'amount', min: 0, max: 1_000_000_000);
        $odometer = $this->odometer($data['odometer'] ?? null);

        if (blank($data['description'] ?? null)) {
            throw ValidationException::withMessages(['description' => __('fleet::records.errors.service-description')]);
        }

        $vendorId = filled($data['vendor_id'] ?? null) ? (int) $data['vendor_id'] : null;

        // The garage must be this company's contact or a shared one, never
        // another client's.
        if ($vendorId) {
            $vendorCompanyId = Partner::withoutGlobalScopes()->whereKey($vendorId)->whereNull('deleted_at')->first(['id', 'company_id']);

            if (! $vendorCompanyId || ($vendorCompanyId->company_id !== null && (int) $vendorCompanyId->company_id !== (int) $vehicle->company_id)) {
                throw ValidationException::withMessages(['vendor_id' => __('fleet::records.errors.other-company')]);
            }
        }

        return DB::transaction(function () use ($vehicle, $data, $servicedAt, $amount, $odometer, $vendorId): ServiceEntry {
            $this->lock($vehicle);

            // A service is dated by day: compare with readings up to its end.
            $this->odometer->assertNotBelow($vehicle, $odometer, $servicedAt->copy()->endOfDay());

            $entry = ServiceEntry::create([
                'vehicle_id'   => $vehicle->getKey(),
                'vendor_id'    => $vendorId,
                'serviced_at'  => $servicedAt->toDateString(),
                'description'  => mb_substr((string) $data['description'], 0, 255),
                'amount'       => $amount,
                'currency_id'  => $this->currencyId($vehicle, $data['currency_id'] ?? null),
                'odometer'     => $odometer,
                'receipt_path' => filled($data['receipt_path'] ?? null) ? (string) $data['receipt_path'] : null,
                'notes'        => filled($data['notes'] ?? null) ? (string) $data['notes'] : null,
            ]);

            VehicleCostRecorded::dispatch($entry);

            return $entry->refresh();
        });
    }

    protected function vehicle(mixed $id): Vehicle
    {
        // Scoped: a vehicle of a company this person does not work in is
        // not found, rather than costed.
        $vehicle = filled($id) ? Vehicle::query()->find((int) $id) : null;

        if (! $vehicle) {
            throw ValidationException::withMessages(['vehicle_id' => __('fleet::records.errors.vehicle-required')]);
        }

        return $vehicle;
    }

    /**
     * @param  class-string  $model
     */
    protected function guard(Vehicle $vehicle, string $model): void
    {
        FleetAccess::ensureEnabled((int) $vehicle->company_id);

        if (! Auth::check()) {
            return;
        }

        Gate::authorize('create', $model);

        // Membership, not only the role: a global role is true for every
        // company id, and Gate::before lets a super admin skip the policy.
        if (! app(CompanyContext::class)->mayWriteTo($vehicle->company_id)) {
            throw ValidationException::withMessages(['vehicle_id' => __('fleet::records.errors.other-company')]);
        }
    }

    protected function currencyId(Vehicle $vehicle, mixed $currencyId): ?int
    {
        return filled($currencyId)
            ? (int) $currencyId
            : Company::withoutGlobalScopes()->whereKey($vehicle->company_id)->value('currency_id');
    }

    protected function lock(Vehicle $vehicle): void
    {
        Vehicle::withoutGlobalScopes()->whereKey($vehicle->getKey())->lockForUpdate()->first();
    }

    protected function moment(mixed $value, string $field): CarbonInterface
    {
        $moment = $value instanceof CarbonInterface ? Carbon::instance($value) : (filled($value) ? Carbon::parse($value) : now());

        if ($moment->isFuture() && ! $moment->isToday()) {
            throw ValidationException::withMessages([$field => __('fleet::records.errors.date-in-future')]);
        }

        return $moment;
    }

    protected function number(mixed $value, string $field, float $min, float $max): float
    {
        if (! is_numeric($value) || (float) $value < $min || (float) $value > $max) {
            throw ValidationException::withMessages([$field => __('fleet::records.errors.number', ['min' => $min])]);
        }

        return (float) $value;
    }

    protected function odometer(mixed $value): ?float
    {
        if (blank($value)) {
            return null;
        }

        if (! is_numeric($value) || (float) $value < 0 || (float) $value > 9_999_999) {
            throw ValidationException::withMessages(['odometer' => __('fleet::records.errors.odometer-invalid')]);
        }

        return round((float) $value, 1);
    }
}
