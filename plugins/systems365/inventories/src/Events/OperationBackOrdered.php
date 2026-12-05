<?php

namespace Systems365\Inventory\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Systems365\Inventory\Models\Delivery;
use Systems365\Inventory\Models\Dropship;
use Systems365\Inventory\Models\InternalTransfer;
use Systems365\Inventory\Models\Operation;
use Systems365\Inventory\Models\Receipt;

class OperationBackOrdered
{
    use Dispatchable, SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(
        public Operation|Receipt|InternalTransfer|Delivery|Dropship $operation
    ) {}
}
