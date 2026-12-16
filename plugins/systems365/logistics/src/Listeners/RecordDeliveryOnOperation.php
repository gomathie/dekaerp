<?php

namespace Systems365\Logistics\Listeners;

use Illuminate\Support\Facades\DB;
use Systems365\Inventory\Models\Operation;
use Systems365\Logistics\Events\ShipmentDelivered;
use Systems365\Logistics\Support\InventoryLink;
use Throwable;

/**
 * Writes "delivered" back onto the Inventory delivery a shipment came from
 * (WP-17, G4), as a note in that delivery's history.
 *
 * The delivery is read past the scopes, by its key and the shipment's
 * company, as ShipmentFromOrder does: the person confirming delivery may be
 * working in another company, or be a driver on a stop link with no
 * session, and a scoped read would find nothing and skip the note silently.
 *
 * A note, not a state change: Inventory's own workflow decides the
 * operation's state, and stock must never move because a lorry arrived.
 * Failures are reported and swallowed: a delivered shipment must not be
 * refused because the warehouse record could not take a note.
 */
class RecordDeliveryOnOperation
{
    public function handle(ShipmentDelivered $event): void
    {
        $shipment = $event->shipment;

        if (! $shipment->inventory_operation_id || ! InventoryLink::availableFor((int) $shipment->company_id)) {
            return;
        }

        try {
            // Its own savepoint: this runs inside the delivery's transaction,
            // and on PostgreSQL a failed insert would otherwise poison it.
            DB::transaction(function () use ($shipment): void {
                $operation = Operation::withoutGlobalScopes()
                    ->whereKey($shipment->inventory_operation_id)
                    ->where('company_id', $shipment->company_id)
                    ->first();

                $operation?->addMessage([
                    'type'       => 'comment',
                    'company_id' => $operation->company_id,
                    'body'       => e(__('logistics::inventory-link.delivered-note', [
                        'shipment' => $shipment->name,
                        'date'     => ($shipment->actual_delivery_at ?? now())->format('Y-m-d H:i'),
                    ])),
                ]);
            });
        } catch (Throwable $e) {
            report($e);
        }
    }
}
