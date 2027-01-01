<?php

namespace Systems365\WaterFactory\Services;

use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Systems365\Partner\Models\Partner;
use Systems365\WaterFactory\Models\GateDriver;

/**
 * The one way a gate sale or load names its driver (plan 13 D-GF-15).
 *
 * A chosen id must be the company's own driver. A typed name reuses the one
 * driver of that name, or makes a new one when there is none; two drivers
 * with the same name are never guessed between, a new one is made instead
 * and the office can merge later by picking.
 */
class GateDrivers
{
    public function resolve(int $companyId, int|string|null $driverId, ?string $typedName, ?string $vehicle, ?int $customerId, ?string $phone = null): ?GateDriver
    {
        if (filled($driverId)) {
            $driver = GateDriver::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->whereNull('deleted_at')
                ->find($driverId);

            if (! $driver) {
                throw ValidationException::withMessages(['gate_driver_id' => __('water-factory::exceptions.other-company')]);
            }
        } else {
            $name = GateSales::text($typedName, 255);

            if ($name === null) {
                return null;
            }

            $name = trim((string) preg_replace('/\s+/', ' ', $name));

            $matches = GateDriver::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->whereNull('deleted_at')
                ->whereRaw('lower(name) = ?', [mb_strtolower($name)])
                ->limit(2)
                ->get();

            $driver = $matches->count() === 1
                ? $matches->first()
                : GateDriver::query()->create(['company_id' => $companyId, 'name' => $name, 'phone' => GateSales::text($phone, 30), 'customer_id' => $customerId]);
        }

        $driver->forceFill(array_filter([
            'last_vehicle_registration' => static::registration($vehicle),
            'last_seen_at'              => now(),
            'phone'                     => $driver->phone ?? GateSales::text($phone, 30),
            'customer_id'               => $driver->customer_id ?? $customerId,
        ], fn ($value): bool => $value !== null))->save();

        return $driver;
    }

    /** Capitals and single spaces, so one lorry is not three (D-GF-15). */
    public static function registration(?string $value): ?string
    {
        $value = GateSales::text($value, 50);

        return $value === null ? null : mb_strtoupper(trim((string) preg_replace('/\s+/', ' ', $value)));
    }

    /**
     * Suggestions while typing: the company's drivers by name, phone or last vehicle.
     * With a customer, only that buyer's drivers, newest first; the term then
     * narrows them and may be empty (the app lists a buyer's drivers once the
     * buyer is picked, 2026-12-31).
     *
     * @return Collection<int, GateDriver>
     */
    public function search(int $companyId, string $term, int $limit = 10, ?int $customerId = null): Collection
    {
        $term = trim($term);

        if ($customerId === null && mb_strlen($term) < 3) {
            return collect();
        }

        // A customer id is a pointer from the phone: another company's
        // contact answers nothing, never that company's drivers. Shared
        // contacts (no company) are allowed, like the customer picker.
        if ($customerId !== null && ! Partner::withoutGlobalScopes()
            ->whereKey($customerId)
            ->whereNull('deleted_at')
            ->where(fn ($query) => $query->where('company_id', $companyId)->orWhereNull('company_id'))
            ->exists()) {
            return collect();
        }

        $like = '%'.addcslashes(mb_strtolower($term), '\\%_').'%';
        $plate = '%'.addcslashes(mb_strtolower(str_replace(' ', '', $term)), '\\%_').'%';

        return GateDriver::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->whereNull('deleted_at')
            ->when($customerId !== null, fn ($query) => $query->where('customer_id', $customerId))
            ->when($term !== '', fn ($query) => $query->where(fn ($query) => $query
                ->whereRaw('lower(name) like ?', [$like])
                ->orWhereRaw('lower(coalesce(phone, \'\')) like ?', [$like])
                ->orWhereRaw('lower(replace(coalesce(last_vehicle_registration, \'\'), \' \', \'\')) like ?', [$plate])))
            ->orderByDesc('last_seen_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }
}
