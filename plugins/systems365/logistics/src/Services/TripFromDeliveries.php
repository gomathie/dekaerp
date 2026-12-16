<?php

namespace Systems365\Logistics\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Systems365\Fleet\Models\Driver;
use Systems365\Fleet\Models\Vehicle;
use Systems365\Logistics\Enums\TripState;
use Systems365\Logistics\Exceptions\DeliveryLinkRefused;
use Systems365\Logistics\Models\Trip;

/**
 * Loads several Inventory deliveries onto one trip in a single step (WP-17,
 * G4 and O7): a new trip with vehicle, trailer, driver and loading dock, or
 * an open trip already planned.
 *
 * Each delivery becomes a confirmed shipment through ShipmentFromDelivery
 * and ShipmentWorkflow, and goes on the trip through DispatchService, so the
 * stops, the capacity check (capacity_check) and the loading order follow
 * the same rules as a shipment added by hand. All or nothing: one refused
 * delivery leaves no trip and no shipments behind.
 */
class TripFromDeliveries
{
    public function __construct(
        protected ShipmentFromDelivery $fromDelivery,
        protected ShipmentWorkflow $workflow,
        protected DispatchService $dispatch,
    ) {}

    /**
     * @param  array<int, int|string>  $operationIds  in loading order
     * @param  array<string, mixed>  $tripData  vehicle_id, trailer_id, driver_id, planned_start_at, loading_dock
     * @return array{trip: Trip, warnings: array<int, string>}
     */
    public function build(array $operationIds, ?Trip $trip = null, array $tripData = []): array
    {
        $operationIds = array_values(array_unique(array_map('intval', $operationIds)));

        if ($operationIds === []) {
            throw DeliveryLinkRefused::because('none-chosen');
        }

        $deliveries = array_map(fn (int $id) => $this->fromDelivery->delivery($id), $operationIds);

        $companyId = (int) ($trip?->company_id ?? $deliveries[0]->company_id);

        foreach ($deliveries as $delivery) {
            // A trip carries one company's goods: stops, charges and the
            // capacity check all belong to the trip's company.
            if ((int) $delivery->company_id !== $companyId) {
                throw DeliveryLinkRefused::because('other-company', ['delivery' => $delivery->name]);
            }

            $this->fromDelivery->authorize($delivery);
        }

        if ($trip && ! in_array($trip->state, [TripState::PLANNED, TripState::ASSIGNED], true)) {
            throw DeliveryLinkRefused::because('trip-closed', ['trip' => $trip->name]);
        }

        if (! $trip && Auth::check()) {
            Gate::authorize('create', Trip::class);
        }

        return DB::transaction(function () use ($deliveries, $trip, $tripData, $companyId): array {
            $trip ??= Trip::create([
                'company_id'       => $companyId,
                'vehicle_id'       => $tripData['vehicle_id'] ?? null,
                'trailer_id'       => $tripData['trailer_id'] ?? null,
                'driver_id'        => $tripData['driver_id'] ?? null,
                'planned_start_at' => $tripData['planned_start_at'] ?? null,
                'loading_dock'     => $tripData['loading_dock'] ?? null,
            ]);

            // The crew comes from a form: a forged id must not put another
            // company's vehicle, trailer or driver on this trip.
            $this->assertCrewBelongs($trip);

            if ($trip->trailer_id) {
                $this->dispatch->assertTrailerFits($trip);
            }

            $shipments = [];

            foreach ($deliveries as $delivery) {
                $shipment = $this->fromDelivery->create((int) $delivery->getKey());

                $shipments[] = $this->workflow->confirm($shipment, [
                    'notes' => __('logistics::inventory-link.event-note', ['delivery' => $delivery->name]),
                ]);
            }

            $warnings = $this->dispatch->assign($trip, $shipments);

            return ['trip' => $trip->refresh(), 'warnings' => $warnings];
        });
    }

    protected function assertCrewBelongs(Trip $trip): void
    {
        $checks = [
            [Vehicle::class, $trip->vehicle_id],
            [Vehicle::class, $trip->trailer_id],
            [Driver::class, $trip->driver_id],
        ];

        foreach ($checks as [$model, $id]) {
            if ($id && (int) $model::withoutGlobalScopes()->whereKey($id)->value('company_id') !== (int) $trip->company_id) {
                throw DeliveryLinkRefused::because('crew-other-company');
            }
        }
    }

    /**
     * Confirmed shipments already on the trip are left alone; only these
     * deliveries are added. Used by "Add deliveries" on an open trip.
     *
     * @param  array<int, int|string>  $operationIds
     * @return array<int, string>
     */
    public function addToTrip(Trip $trip, array $operationIds): array
    {
        return $this->build($operationIds, $trip)['warnings'];
    }
}
