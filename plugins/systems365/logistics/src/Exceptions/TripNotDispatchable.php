<?php

namespace Systems365\Logistics\Exceptions;

use RuntimeException;
use Systems365\Fleet\Models\Driver;
use Systems365\Fleet\Models\Vehicle;

/**
 * A trip cannot leave because of who or what is on it.
 *
 * These are refusals, not capacity warnings: an expired licence or an inactive
 * vehicle blocks the dispatch outright, while a capacity overrun only warns
 * (D5). Keep that distinction - see DispatchService::capacityWarnings().
 */
class TripNotDispatchable extends RuntimeException
{
    public static function noVehicle(): self
    {
        return new self(__('logistics::exceptions.trip-no-vehicle'));
    }

    /**
     * WP-22: a trailer has no engine; it rides behind the trip's vehicle.
     */
    public static function vehicleIsTrailer(Vehicle $vehicle): self
    {
        return new self(__('logistics::trailers.refusals.vehicle-is-trailer', [
            'vehicle' => $vehicle->registration_no ?? $vehicle->name ?? '#'.$vehicle->getKey(),
        ]));
    }

    /**
     * WP-22: the trailer is missing, another company's, or not a trailer.
     */
    public static function notATrailer(): self
    {
        return new self(__('logistics::trailers.refusals.not-a-trailer'));
    }

    public static function noDriver(): self
    {
        return new self(__('logistics::exceptions.trip-no-driver'));
    }

    public static function inactiveVehicle(Vehicle $vehicle): self
    {
        return new self(__('logistics::exceptions.trip-inactive-vehicle', [
            'vehicle' => $vehicle->registration_no ?? $vehicle->name ?? '#'.$vehicle->getKey(),
        ]));
    }

    public static function vehicleOffTheRoad(Vehicle $vehicle): self
    {
        return new self(__('logistics::exceptions.trip-vehicle-off-the-road', [
            'vehicle' => $vehicle->registration_no ?? $vehicle->name ?? '#'.$vehicle->getKey(),
        ]));
    }

    public static function inactiveDriver(Driver $driver): self
    {
        return new self(__('logistics::exceptions.trip-inactive-driver', [
            'driver' => $driver->name ?? '#'.$driver->getKey(),
        ]));
    }

    public static function expiredLicense(Driver $driver): self
    {
        return new self(__('logistics::exceptions.trip-expired-license', [
            'driver' => $driver->name ?? '#'.$driver->getKey(),
            'date'   => optional($driver->license_expires_at)->toFormattedDateString() ?? '-',
        ]));
    }

    /**
     * An expired vehicle or driver document while the company blocks on
     * them (WP-14, D17). The message is the Fleet checker's own sentence,
     * so dispatch and the documents list name the paper the same way.
     */
    public static function expiredDocument(string $message): self
    {
        return new self(__('logistics::exceptions.trip-expired-document', [
            'document' => $message,
        ]));
    }

    public static function shipmentNotConfirmed(string $shipment): self
    {
        return new self(__('logistics::exceptions.trip-shipment-not-confirmed', [
            'shipment' => $shipment,
        ]));
    }
}
