<?php

namespace Systems365\Logistics\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Systems365\Logistics\Enums\ShipmentEventSource;
use Systems365\Logistics\Enums\ShipmentEventType;
use Systems365\Logistics\Enums\ShipmentState;
use Systems365\Logistics\Events\ShipmentDelivered;
use Systems365\Logistics\Exceptions\CannotCreateReturn;
use Systems365\Logistics\Exceptions\InvalidShipmentTransition;
use Systems365\Logistics\Models\Shipment;
use Systems365\Logistics\Models\ShipmentEvent;
use Systems365\Logistics\Models\ShipmentLine;
use Systems365\Logistics\Support\LogisticsAccess;

/**
 * The only place a shipment's state changes.
 *
 * Every transition is checked against ShipmentState::transitions(), recorded as a
 * shipment event, and logged to chatter by HasLogActivity (state is one of the
 * logged attributes). Callers never assign `state` directly.
 *
 * Authorisation is repeated here because the super-admin Gate::before bypass
 * skips policies, and because dispatch, delivery and telematics call this
 * service outside the Filament actions.
 */
class ShipmentWorkflow
{
    /**
     * The event written when a shipment reaches a state.
     *
     * @var array<string, ShipmentEventType>
     */
    protected const EVENTS = [
        'draft'            => ShipmentEventType::CREATED,
        'confirmed'        => ShipmentEventType::CONFIRMED,
        'awaiting_pickup'  => ShipmentEventType::TRIP_ASSIGNED,
        'picked_up'        => ShipmentEventType::PICKED_UP,
        'in_transit'       => ShipmentEventType::IN_TRANSIT,
        'out_for_delivery' => ShipmentEventType::OUT_FOR_DELIVERY,
        'delivered'        => ShipmentEventType::DELIVERED,
        'on_hold'          => ShipmentEventType::PUT_ON_HOLD,
        'failed_delivery'  => ShipmentEventType::DELIVERY_FAILED,
        'returned'         => ShipmentEventType::RETURNED,
        'cancelled'        => ShipmentEventType::CANCELLED,
    ];

    /**
     * @param  array<string, mixed>  $context  ability, notes, source, user_id, occurred_at,
     *                                         trip_id, stop_id, location_label, latitude,
     *                                         longitude, metadata
     */
    public function transition(Shipment $shipment, ShipmentState $to, array $context = []): Shipment
    {
        LogisticsAccess::ensureEnabled($shipment->company_id);

        $this->authorize($shipment, $context);

        $from = $shipment->state;

        if (! $from->canTransitionTo($to)) {
            throw InvalidShipmentTransition::between($from, $to);
        }

        return DB::transaction(function () use ($shipment, $to, $context): Shipment {
            $shipment->state = $to;

            $this->stampTimestamps($shipment, $to);

            $shipment->save();

            $this->recordEvent($shipment, self::EVENTS[$to->value], $context);

            // WP-16: the customer hears about it after commit, never before,
            // and a failed message never undoes the state change. Here, not in
            // a caller, so every path (panel, dispatch, stop link) notifies.
            app(CustomerNotifications::class)->queue($shipment, $to);
            // WP-17: other plugins hear about a delivery instead of Logistics
            // writing into them (the Inventory delivery gets a note).
            if ($to === ShipmentState::DELIVERED) {
                ShipmentDelivered::dispatch($shipment);
            }

            return $shipment;
        });
    }

    public function confirm(Shipment $shipment, array $context = []): Shipment
    {
        return $this->transition($shipment, ShipmentState::CONFIRMED, $context + ['ability' => 'confirm']);
    }

    public function hold(Shipment $shipment, array $context = []): Shipment
    {
        return $this->transition($shipment, ShipmentState::ON_HOLD, $context + ['ability' => 'update']);
    }

    public function release(Shipment $shipment, array $context = []): Shipment
    {
        return $this->transition($shipment, ShipmentState::CONFIRMED, $context + ['ability' => 'update']);
    }

    public function cancel(Shipment $shipment, array $context = []): Shipment
    {
        return $this->transition($shipment, ShipmentState::CANCELLED, $context + ['ability' => 'cancel']);
    }

    /**
     * WP-24 (§6b O11): a draft return shipment that brings the goods of a
     * delivered or undeliverable shipment back, on the reversed route.
     *
     * Refused from any other state: goods still on their way, on hold or
     * cancelled have nothing to come back from, and a return made early
     * would double-book the same cargo. One open return per shipment (a
     * cancelled return does not count), so a double click cannot make two;
     * and a return is not returned again: sending goods out once more is a
     * new shipment. The original is locked while this runs and its state is
     * left alone: a failed delivery stays open for retry or return-to-sender.
     *
     * @param  array<string, mixed>  $context
     */
    public function createReturn(Shipment $original, array $context = []): Shipment
    {
        LogisticsAccess::ensureEnabled($original->company_id);

        if (($context['source'] ?? null) !== ShipmentEventSource::SYSTEM && Auth::check()) {
            Gate::authorize('create', Shipment::class);
            Gate::authorize('update', $original);
        }

        return DB::transaction(function () use ($original, $context): Shipment {
            // Re-read and lock: the state decides, and two clicks must not
            // both pass the open-return check below.
            $original = Shipment::query()->whereKey($original->getKey())->lockForUpdate()->firstOrFail();

            if (! in_array($original->state, [ShipmentState::DELIVERED, ShipmentState::FAILED_DELIVERY], true)) {
                throw CannotCreateReturn::wrongState($original);
            }

            if ($original->return_of_id) {
                throw CannotCreateReturn::isReturn($original);
            }

            $existing = Shipment::withoutGlobalScopes()
                ->where('return_of_id', $original->getKey())
                ->whereNull('deleted_at')
                ->where('state', '!=', ShipmentState::CANCELLED->value)
                ->value('name');

            if ($existing) {
                throw CannotCreateReturn::alreadyReturned($original, (string) $existing);
            }

            // Reversed route: the delivery point becomes the pickup. company_id
            // is the original's, never the session's.
            $return = new Shipment;
            $return->forceFill(['return_of_id' => $original->getKey()]);
            $return->fill([
                'company_id'               => $original->company_id,
                'customer_id'              => $original->customer_id,
                'customer_reference'       => $original->customer_reference,
                'pickup_address_id'        => $original->delivery_address_id,
                'delivery_address_id'      => $original->pickup_address_id,
                'origin_label'             => $original->destination_label,
                'destination_label'        => $original->origin_label,
                'transport_mode'           => $original->transport_mode,
                'priority'                 => $original->priority,
                'service_type_id'          => $original->service_type_id,
                'currency_id'              => $original->currency_id,
                'incoterm_id'              => $original->incoterm_id,
                'is_fragile'               => $original->is_fragile,
                'is_hazardous'             => $original->is_hazardous,
                'is_confidential'          => $original->is_confidential,
                'confidential_description' => $original->confidential_description,
                'consignor_partner_id'     => $original->consignor_partner_id,
            ])->save();

            // The same cargo comes back. Lines take the return's company
            // (InheritsParentCompany); read past the scopes by the original's
            // key, as the session may be another company's.
            ShipmentLine::withoutGlobalScopes()
                ->where('shipment_id', $original->getKey())
                ->orderBy('sort')
                ->get()
                ->each(fn (ShipmentLine $line) => $return->lines()->create($line->only([
                    'sort', 'line_type', 'product_id', 'description', 'quantity', 'weight_kg',
                    'length_cm', 'width_cm', 'height_cm', 'volume_m3', 'declared_value',
                    'handling_instructions', 'package_type_id',
                ])));

            app(ShipmentTotals::class)->recalculate($return);

            $this->recordEvent($return, ShipmentEventType::CREATED, $context + [
                'notes' => __('logistics::filament/clusters/operations/resources/shipment.actions.create-return.event', ['shipment' => $original->name]),
            ]);

            return $return;
        });
    }

    /**
     * Write a timeline entry without changing the state (arrivals, positions, notes).
     *
     * @param  array<string, mixed>  $context
     */
    public function recordEvent(Shipment $shipment, ShipmentEventType $type, array $context = []): ShipmentEvent
    {
        return ShipmentEvent::create([
            'shipment_id'    => $shipment->id,
            'company_id'     => $shipment->company_id,
            'type'           => $type,
            'source'         => $context['source'] ?? ShipmentEventSource::USER,
            'user_id'        => $context['user_id'] ?? Auth::id(),
            'occurred_at'    => $context['occurred_at'] ?? now(),
            'notes'          => $context['notes'] ?? null,
            'trip_id'        => $context['trip_id'] ?? null,
            'stop_id'        => $context['stop_id'] ?? null,
            'location_label' => $context['location_label'] ?? null,
            'latitude'       => $context['latitude'] ?? null,
            'longitude'      => $context['longitude'] ?? null,
            'metadata'       => $context['metadata'] ?? null,
        ]);
    }

    protected function stampTimestamps(Shipment $shipment, ShipmentState $to): void
    {
        if ($to === ShipmentState::PICKED_UP) {
            $shipment->actual_pickup_at ??= now();
        }

        if ($to === ShipmentState::DELIVERED) {
            $shipment->actual_delivery_at ??= now();
        }
    }

    /**
     * @param  array<string, mixed>  $context
     */
    protected function authorize(Shipment $shipment, array $context): void
    {
        $ability = $context['ability'] ?? null;

        // System and telematics callers have no user to authorise.
        if (! $ability || ($context['source'] ?? null) === ShipmentEventSource::SYSTEM || ! Auth::check()) {
            return;
        }

        Gate::authorize($ability, $shipment);
    }
}
