<?php

namespace Systems365\Logistics\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Systems365\Logistics\Models\Shipment;

/**
 * A shipment reached Delivered (fired by ShipmentWorkflow, inside its
 * transaction). Other plugins listen instead of Logistics writing into
 * them; WP-17 uses it to tell the Inventory delivery it came from.
 */
class ShipmentDelivered
{
    use Dispatchable;

    public function __construct(public Shipment $shipment) {}
}
