<?php

namespace Systems365\Fleet\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Systems365\Fleet\Models\FuelEntry;
use Systems365\Fleet\Models\ServiceEntry;

/**
 * A fuel or service entry was recorded (WP-15, O2). Dispatched inside the
 * recording transaction, so a listener that refuses rolls the entry back.
 *
 * Logistics listens and books the cost as an expense on its WP-8 approval
 * path; Fleet itself never names Logistics.
 */
class VehicleCostRecorded
{
    use Dispatchable;

    public function __construct(public FuelEntry|ServiceEntry $entry) {}
}
